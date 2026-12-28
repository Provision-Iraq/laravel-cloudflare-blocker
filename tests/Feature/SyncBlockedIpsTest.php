<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use ProvisionIraq\CloudflareBlocker\Exceptions\CloudflareOperationFailed;
use ProvisionIraq\CloudflareBlocker\Facades\CloudflareBlocker;
use ProvisionIraq\CloudflareBlocker\Models\BlockedIp;

const LISTS_URL = 'https://api.cloudflare.com/client/v4/accounts/account/rules/lists';

/**
 * @param  list<array{id: string, ip: string, comment?: string}>  $items
 * @param  list<array<string, string>>  $operations
 * @param  list<int>  $writes
 */
function fakeCloudflare(array $items = [], array $operations = [['status' => 'completed']], array $writes = [200]): void
{
    $operation = Http::sequence();
    $write = Http::sequence();

    foreach ($operations as $result) {
        $operation->push(['result' => $result]);
    }

    foreach ($writes as $status) {
        $write->push(['result' => ['operation_id' => 'operation']], $status);
    }

    $operation->whenEmpty(Http::response(['result' => array_last($operations)]));
    $write->whenEmpty(Http::response(['result' => ['operation_id' => 'operation']], array_last($writes)));

    Http::fake([
        LISTS_URL.'/bulk_operations/operation' => $operation,
        LISTS_URL.'/list/items*' => static fn (Request $request) => $request->method() === 'GET'
            ? Http::response(['result' => $items])
            : $write($request),
    ]);
}

/**
 * @return list<mixed>
 */
function sent(string $method): array
{
    return Http::recorded(static fn (Request $request): bool => $request->method() === $method)
        ->map(static fn (array $pair): mixed => $pair[0]->data())
        ->values()
        ->all();
}

beforeEach(function (): void {
    config([
        'cloudflare-blocker.project' => 'panel',
        'cloudflare-blocker.api_token' => 'token',
        'cloudflare-blocker.account_id' => 'account',
        'cloudflare-blocker.list_id' => 'list',
    ]);
});

it('adds new blocks with the name of the project', function (): void {
    fakeCloudflare();
    CloudflareBlocker::block('8.8.4.4');

    $this->artisan('cloudflare-blocker:sync')->expectsOutput('Added 1, removed 0.')->assertSuccessful();

    expect(sent('POST'))->toBe([[['ip' => '8.8.4.4', 'comment' => 'panel']]]);
    Http::assertSent(static fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer token'));
});

it('removes only its own items', function (): void {
    fakeCloudflare([
        ['id' => 'mine', 'ip' => '8.8.4.4', 'comment' => 'panel'],
        ['id' => 'theirs', 'ip' => '8.8.8.8', 'comment' => 'website'],
        ['id' => 'manual', 'ip' => '9.9.9.9'],
    ]);

    $this->artisan('cloudflare-blocker:sync')->expectsOutput('Added 0, removed 1.')->assertSuccessful();

    expect(sent('DELETE'))->toBe([['items' => [['id' => 'mine']]]]);
});

it('deletes ended blocks', function (): void {
    fakeCloudflare();
    CloudflareBlocker::block('8.8.4.4', until: now()->addHour());
    $this->travel(2)->hours();

    $this->artisan('cloudflare-blocker:sync')->assertSuccessful();

    expect(BlockedIp::query()->count())->toBe(0)
        ->and(sent('POST'))->toBeEmpty();
});

it('writes nothing when the list is up to date', function (): void {
    fakeCloudflare([['id' => 'mine', 'ip' => '8.8.4.4', 'comment' => 'panel']]);
    CloudflareBlocker::block('8.8.4.4');

    $this->artisan('cloudflare-blocker:sync')->expectsOutput('Added 0, removed 0.')->assertSuccessful();

    Http::assertSentCount(1);
});

it('keeps the blocks that end last when there are too many', function (): void {
    fakeCloudflare();
    config(['cloudflare-blocker.max_items' => 1]);
    CloudflareBlocker::block('8.8.4.4', until: now()->addHour());
    CloudflareBlocker::block('8.8.8.8', until: now()->addDay());

    $this->artisan('cloudflare-blocker:sync')->assertSuccessful();

    expect(sent('POST'))->toBe([[['ip' => '8.8.8.8', 'comment' => 'panel']]]);
});

it('reads every page of the list', function (): void {
    Http::fakeSequence()
        ->push(['result' => [['id' => 'a', 'ip' => '8.8.4.4', 'comment' => 'panel']], 'result_info' => ['cursors' => ['after' => 'next']]])
        ->push(['result' => [['id' => 'b', 'ip' => '8.8.8.8', 'comment' => 'panel']]]);
    CloudflareBlocker::block('8.8.4.4');
    CloudflareBlocker::block('8.8.8.8');

    $this->artisan('cloudflare-blocker:sync')->expectsOutput('Added 0, removed 0.')->assertSuccessful();

    Http::assertSent(static fn (Request $request): bool => str_contains($request->url(), 'cursor=next'));
});

it('waits for a pending operation to complete', function (): void {
    fakeCloudflare(operations: [['status' => 'pending'], ['status' => 'running'], ['status' => 'completed']]);
    CloudflareBlocker::block('8.8.4.4');

    $this->artisan('cloudflare-blocker:sync')->assertSuccessful();

    Sleep::assertSleptTimes(2);
});

it('stops at once with the reason when Cloudflare fails the operation', function (): void {
    fakeCloudflare(operations: [['status' => 'failed', 'error' => 'the list is full']]);
    CloudflareBlocker::block('8.8.4.4');

    expect(fn () => $this->artisan('cloudflare-blocker:sync')->run())
        ->toThrow(CloudflareOperationFailed::class, 'the list is full');

    Sleep::assertNeverSlept();
});

it('gives up when Cloudflare never confirms the operation', function (): void {
    fakeCloudflare(operations: [['status' => 'running']]);
    CloudflareBlocker::block('8.8.4.4');

    expect(fn () => $this->artisan('cloudflare-blocker:sync')->run())
        ->toThrow(RuntimeException::class, 'did not confirm the update in time');
});

it('tries again while another operation is pending on the account', function (): void {
    fakeCloudflare(writes: [429, 429, 200]);
    CloudflareBlocker::block('8.8.4.4');

    $this->artisan('cloudflare-blocker:sync')->expectsOutput('Added 1, removed 0.')->assertSuccessful();

    expect(sent('POST'))->toHaveCount(3);
});

it('does not repeat a write that Cloudflare refuses for another reason', function (): void {
    fakeCloudflare(writes: [403]);
    CloudflareBlocker::block('8.8.4.4');

    expect(fn () => $this->artisan('cloudflare-blocker:sync')->run())->toThrow(RequestException::class)
        ->and(sent('POST'))->toHaveCount(1);
});

it('fails when a setting is missing', function (string $key): void {
    config(['cloudflare-blocker.'.$key => null]);

    $this->artisan('cloudflare-blocker:sync')
        ->expectsOutputToContain("Missing config: cloudflare-blocker.{$key}")
        ->assertFailed();

    Http::assertNothingSent();
})->with(['project', 'api_token', 'account_id', 'list_id']);
