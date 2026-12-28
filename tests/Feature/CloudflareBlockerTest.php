<?php

declare(strict_types=1);

use ProvisionIraq\CloudflareBlocker\Facades\CloudflareBlocker;
use ProvisionIraq\CloudflareBlocker\Models\BlockedIp;

beforeEach(function (): void {
    $this->freezeSecond();
});

it('blocks an IP for the configured hours', function (): void {
    config(['cloudflare-blocker.block_hours' => 5]);

    expect(CloudflareBlocker::block('8.8.4.4'))->toBeTrue()
        ->and(CloudflareBlocker::isBlocked('8.8.4.4'))->toBeTrue()
        ->and(BlockedIp::query()->sole()->expires_at->equalTo(now()->addHours(5)))->toBeTrue();
});

it('ends a block by itself', function (): void {
    CloudflareBlocker::block('8.8.4.4', until: now()->addHour());

    $this->travel(61)->minutes();

    expect(CloudflareBlocker::isBlocked('8.8.4.4'))->toBeFalse();
});

it('extends a block but never shortens it', function (): void {
    CloudflareBlocker::block('8.8.4.4', until: now()->addDays(2));
    CloudflareBlocker::block('8.8.4.4', until: now()->addDay());

    expect(BlockedIp::query()->sole()->expires_at->equalTo(now()->addDays(2)))->toBeTrue();

    CloudflareBlocker::block('8.8.4.4', until: now()->addDays(3));

    expect(BlockedIp::query()->sole()->expires_at->equalTo(now()->addDays(3)))->toBeTrue();
});

it('unblocks an IP', function (): void {
    CloudflareBlocker::block('8.8.4.4');

    expect(CloudflareBlocker::unblock('8.8.4.4'))->toBeTrue()
        ->and(CloudflareBlocker::isBlocked('8.8.4.4'))->toBeFalse()
        ->and(CloudflareBlocker::unblock('8.8.4.4'))->toBeFalse();
});

it('blocks the whole /64 range of an IPv6 address', function (): void {
    CloudflareBlocker::block('2a00:1450:4001:82a::200e');

    expect(BlockedIp::query()->sole()->ip)->toBe('2a00:1450:4001:82a::/64')
        ->and(CloudflareBlocker::isBlocked('2a00:1450:4001:82a::1'))->toBeTrue()
        ->and(CloudflareBlocker::isBlocked('2a00:1450:4001:82b::1'))->toBeFalse();
});

it('treats every form of a mapped IPv4 address as that IPv4 address', function (string $ip): void {
    expect(CloudflareBlocker::block($ip))->toBeTrue()
        ->and(BlockedIp::query()->sole()->ip)->toBe('8.8.4.4');
})->with(['::ffff:8.8.4.4', '::FFFF:8.8.4.4', '::ffff:808:404', '0:0:0:0:0:ffff:808:404']);

it('never blocks a protected IP', function (string $ip): void {
    config(['cloudflare-blocker.never_block' => ['198.51.100.0/24', '104.16.0.0/13', '2606:4700::/32']]);

    expect(CloudflareBlocker::block($ip))->toBeFalse()
        ->and(BlockedIp::query()->count())->toBe(0);
})->with(['127.0.0.1', '10.0.0.5', '192.168.1.1', '::1', '::ffff:7f00:1', '198.51.100.7', '104.16.0.1', '2606:4700::1']);

it('protects a single IPv6 address inside a blocked range', function (): void {
    config(['cloudflare-blocker.never_block' => ['2a00:1450:4001:82a::5']]);

    expect(CloudflareBlocker::block('2a00:1450:4001:82a::200e'))->toBeFalse();
});

it('rejects an invalid IP', function (string $ip): void {
    CloudflareBlocker::block($ip);
})->with(['', 'not-an-ip', '256.1.1.1', '8.8.4.4/24', '::ffff:'])->throws(InvalidArgumentException::class);
