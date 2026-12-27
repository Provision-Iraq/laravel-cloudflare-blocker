<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker;

use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ProvisionIraq\CloudflareBlocker\Models\BlockedIp;
use Symfony\Component\HttpFoundation\IpUtils;

final readonly class CloudflareBlocker
{
    public function block(string $ip, ?CarbonInterface $until = null): bool
    {
        $address = $this->address($ip);

        if ($this->isProtected($address)) {
            return false;
        }

        $until ??= now()->addHours(config()->integer('cloudflare-blocker.block_hours'));

        $blocked = BlockedIp::query()->firstOrCreate(['ip' => $address], ['expires_at' => $until]);

        if ($blocked->expires_at->lessThan($until)) {
            $blocked->update(['expires_at' => $until]);
        }

        return true;
    }

    public function unblock(string $ip): bool
    {
        return BlockedIp::query()->where('ip', $this->address($ip))->delete() > 0;
    }

    public function isBlocked(string $ip): bool
    {
        return BlockedIp::query()->where('ip', $this->address($ip))->where('expires_at', '>', now())->exists();
    }

    private function address(string $ip): string
    {
        $ip = Str::chopStart($ip, '::ffff:');

        throw_if(filter_var($ip, FILTER_VALIDATE_IP) === false, InvalidArgumentException::class, "Invalid IP address: {$ip}");

        return str_contains($ip, ':') ? IpUtils::anonymize($ip).'/64' : $ip;
    }

    private function isProtected(string $address): bool
    {
        /** @var list<string> $ranges */
        $ranges = [...IpUtils::PRIVATE_SUBNETS, ...config()->array('cloudflare-blocker.never_block')];

        return array_any($ranges, static fn (string $range): bool => IpUtils::checkIp(Str::before($address, '/'), $range)
            || IpUtils::checkIp(Str::before($range, '/'), $address));
    }
}
