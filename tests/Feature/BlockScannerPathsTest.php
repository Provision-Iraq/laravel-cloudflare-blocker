<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Route;
use ProvisionIraq\CloudflareBlocker\Facades\CloudflareBlocker;
use ProvisionIraq\CloudflareBlocker\Middleware\BlockScannerPaths;
use ProvisionIraq\CloudflareBlocker\Models\BlockedIp;

const VISITOR = '203.0.114.9';

beforeEach(function (): void {
    Route::get('/', static fn (): string => 'home');

    $this->withServerVariables(['REMOTE_ADDR' => VISITOR]);
});

it('blocks nobody until the middleware is added', function (): void {
    $this->get('/wp-login.php')->assertNotFound();

    expect(BlockedIp::query()->count())->toBe(0);
});

describe('when the middleware is added', function (): void {
    beforeEach(function (): void {
        $this->app->make(Kernel::class)->pushMiddleware(BlockScannerPaths::class);
    });

    it('blocks a visitor who asks for a scanner path', function (string $path): void {
        $this->get($path)->assertNotFound();

        expect(CloudflareBlocker::isBlocked(VISITOR))->toBeTrue();
    })->with(['/.env', '/.env.backup', '/.git/config', '/wp-login.php', '/wp-admin/setup.php']);

    it('lets other requests through', function (): void {
        $this->get('/')->assertOk()->assertSee('home');

        expect(BlockedIp::query()->count())->toBe(0);
    });

    it('does not block a visitor sent by another site', function (): void {
        $this->get('/wp-login.php', ['Sec-Fetch-Site' => 'cross-site'])->assertNotFound();

        expect(BlockedIp::query()->count())->toBe(0);
    });

    it('blocks nobody when there are no scanner paths', function (): void {
        config(['cloudflare-blocker.scanner_paths' => []]);

        $this->get('/wp-login.php')->assertNotFound();

        expect(BlockedIp::query()->count())->toBe(0);
    });
});
