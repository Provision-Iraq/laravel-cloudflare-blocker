<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker\Facades;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Facade;
use Override;
use ProvisionIraq\CloudflareBlocker\CloudflareBlocker as Blocker;

/**
 * @method static bool block(string $ip, ?CarbonInterface $until = null)
 * @method static bool unblock(string $ip)
 * @method static bool isBlocked(string $ip)
 *
 * @see Blocker
 */
final class CloudflareBlocker extends Facade
{
    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return Blocker::class;
    }
}
