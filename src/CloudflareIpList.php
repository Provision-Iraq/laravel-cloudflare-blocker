<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use ProvisionIraq\CloudflareBlocker\Exceptions\CloudflareOperationFailed;
use RuntimeException;
use Throwable;

final readonly class CloudflareIpList
{
    /**
     * @return Collection<int, array{id: string, ip: string, comment?: string|null}>
     */
    public function items(): Collection
    {
        $items = [];
        $cursor = null;

        do {
            $response = $this->client()->get($this->path(), ['per_page' => 500, 'cursor' => $cursor]);

            /** @var list<array{id: string, ip: string, comment?: string|null}> $page */
            $page = $response->json('result') ?? [];
            $items = [...$items, ...$page];
            $cursor = $response->json('result_info.cursors.after');
        } while (filled($cursor));

        return collect($items);
    }

    /**
     * @param  Collection<int, array{ip: string, comment: string}>  $items
     */
    public function add(Collection $items): void
    {
        $this->waitFor($this->writer()->withBody($items->values()->toJson())->post($this->path()));
    }

    /**
     * @param  Collection<int, array{id: string}>  $items
     */
    public function remove(Collection $items): void
    {
        $this->waitFor($this->writer()->delete($this->path(), ['items' => $items->values()->all()]));
    }

    private function waitFor(Response $response): void
    {
        $operation = 'bulk_operations/'.$response->fluent('result')->string('operation_id');

        retry(10, function () use ($operation): void {
            $result = $this->client()->get($operation)->fluent('result');
            $status = $result->string('status')->value();

            throw_if($status === 'failed', CloudflareOperationFailed::because($result->string('error')->value()));
            throw_if($status !== 'completed', RuntimeException::class, 'Cloudflare did not confirm the update in time. Run the sync again.');
        }, 1000, static fn (Throwable $e): bool => ! $e instanceof CloudflareOperationFailed);
    }

    private function path(): string
    {
        return config()->string('cloudflare-blocker.list_id').'/items';
    }

    /**
     * Cloudflare runs one bulk operation per account at a time and answers 429 while another
     * one is pending, such as the sync of another project.
     */
    private function writer(): PendingRequest
    {
        return $this->client()->retry(
            [1000, 2000, 3000, 5000, 5000],
            when: static fn (Throwable $e): bool => $e instanceof RequestException && $e->response->status() === 429,
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl('https://api.cloudflare.com/client/v4/accounts/'.config()->string('cloudflare-blocker.account_id').'/rules/lists')
            ->withToken(config()->string('cloudflare-blocker.api_token'))
            ->timeout(10)
            ->throw();
    }
}
