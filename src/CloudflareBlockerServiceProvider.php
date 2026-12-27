<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;
use Override;
use ProvisionIraq\CloudflareBlocker\Commands\SyncBlockedIps;
use ProvisionIraq\CloudflareBlocker\Middleware\BlockScannerPaths;

final class CloudflareBlockerServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cloudflare-blocker.php', 'cloudflare-blocker');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/cloudflare-blocker.php' => config_path('cloudflare-blocker.php'),
        ], 'cloudflare-blocker-config');

        $this->commands([SyncBlockedIps::class]);

        $this->app->make(Kernel::class)->pushMiddleware(BlockScannerPaths::class);
    }
}
