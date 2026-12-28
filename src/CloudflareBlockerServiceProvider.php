<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker;

use Illuminate\Support\ServiceProvider;
use Override;
use ProvisionIraq\CloudflareBlocker\Commands\SyncBlockedIps;

final class CloudflareBlockerServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cloudflare-blocker.php', 'cloudflare-blocker');
    }

    public function boot(): void
    {
        // Registered outside the console too, so Artisan::call() works from a request.
        $this->commands([SyncBlockedIps::class]);

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/cloudflare-blocker.php' => config_path('cloudflare-blocker.php'),
        ], ['cloudflare-blocker', 'cloudflare-blocker-config']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['cloudflare-blocker', 'cloudflare-blocker-migrations']);
    }
}
