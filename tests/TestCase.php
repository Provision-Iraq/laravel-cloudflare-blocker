<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Orchestra\Testbench\TestCase as Orchestra;
use Override;
use ProvisionIraq\CloudflareBlocker\CloudflareBlockerServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Sleep::fake();
    }

    #[Override]
    protected function getPackageProviders($app): array
    {
        return [CloudflareBlockerServiceProvider::class];
    }

    #[Override]
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
