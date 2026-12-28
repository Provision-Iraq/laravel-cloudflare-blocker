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
    private const string MAPPED_IPV4_PREFIX = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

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
        $packed = filter_var($ip, FILTER_VALIDATE_IP) === false ? false : inet_pton($ip);

        throw_if($packed === false, InvalidArgumentException::class, "Invalid IP address: {$ip}");

        // An IPv4 visitor can arrive as IPv6, such as ::ffff:203.0.113.10 or ::ffff:cb00:710a.
        if (str_starts_with($packed, self::MAPPED_IPV4_PREFIX)) {
            $packed = substr($packed, strlen(self::MAPPED_IPV4_PREFIX));
        }

        $address = (string) inet_ntop($packed);

        return str_contains($address, ':') ? IpUtils::anonymize($address).'/64' : $address;
    }

    private function isProtected(string $address): bool
    {
        /** @var list<string> $ranges */
        $ranges = [...IpUtils::PRIVATE_SUBNETS, ...config()->array('cloudflare-blocker.never_block')];

        return array_any($ranges, static fn (string $range): bool => IpUtils::checkIp(Str::before($address, '/'), $range)
            || IpUtils::checkIp(Str::before($range, '/'), $address));
    }
}
