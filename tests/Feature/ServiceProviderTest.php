<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use ProvisionIraq\CloudflareBlocker\CloudflareBlockerServiceProvider;
use ProvisionIraq\CloudflareBlocker\Middleware\BlockScannerPaths;

/**
 * @return list<string>
 */
function publishedBy(string $tag): array
{
    return array_values(ServiceProvider::pathsToPublish(CloudflareBlockerServiceProvider::class, $tag));
}

it('publishes the config and the migration with one tag', function (): void {
    expect(publishedBy('cloudflare-blocker'))->toEqualCanonicalizing([
        config_path('cloudflare-blocker.php'),
        database_path('migrations'),
    ]);
});

it('publishes the config and the migration separately', function (): void {
    expect(publishedBy('cloudflare-blocker-config'))->toBe([config_path('cloudflare-blocker.php')])
        ->and(publishedBy('cloudflare-blocker-migrations'))->toBe([database_path('migrations')]);
});

it('copies the files into the application', function (): void {
    $config = config_path('cloudflare-blocker.php');
    $migrations = database_path('migrations/*_create_blocked_ips_table.php');
    $clean = static fn (): bool => File::delete([$config, ...File::glob($migrations)]);

    $clean();

    try {
        $this->artisan('vendor:publish', ['--tag' => 'cloudflare-blocker'])->assertSuccessful();

        expect($config)->toBeFile()
            ->and(File::glob($migrations))->toHaveCount(1);
    } finally {
        $clean();
    }
});

it('does not load the migration by itself', function (): void {
    $migrator = new Migrator($this->app->make('migration.repository'), $this->app->make('db'), $this->app->make('files'));
    $this->app->instance('migrator', $migrator);

    (new CloudflareBlockerServiceProvider($this->app))->boot();

    expect($migrator->paths())->toBeEmpty();
});

it('does not add the scanner middleware by itself', function (): void {
    expect($this->app->make(Kernel::class)->hasMiddleware(BlockScannerPaths::class))->toBeFalse();
});

it('registers the sync command', function (): void {
    expect(Artisan::all())->toHaveKey('cloudflare-blocker:sync');
});
