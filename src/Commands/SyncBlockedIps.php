<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use ProvisionIraq\CloudflareBlocker\CloudflareIpList;
use ProvisionIraq\CloudflareBlocker\Models\BlockedIp;

#[Description('Sync the blocked IPs of this project to the Cloudflare IP list')]
#[Signature('cloudflare-blocker:sync')]
final class SyncBlockedIps extends Command
{
    public function handle(CloudflareIpList $list): void
    {
        foreach (['project', 'api_token', 'account_id', 'list_id'] as $key) {
            if (blank(config('cloudflare-blocker.'.$key))) {
                $this->fail("Missing config: cloudflare-blocker.{$key}");
            }
        }

        $project = config()->string('cloudflare-blocker.project');

        BlockedIp::query()->where('expires_at', '<=', now())->delete();

        $blocked = BlockedIp::query()
            ->latest('expires_at')
            ->limit(config()->integer('cloudflare-blocker.max_items'))
            ->get()
            ->toBase()
            ->map(static fn (BlockedIp $blocked): string => $blocked->ip);

        $items = $list->items();

        $stale = $items
            ->filter(static fn (array $item): bool => ($item['comment'] ?? null) === $project)
            ->whereNotIn('ip', $blocked)
            ->map(static fn (array $item): array => ['id' => $item['id']]);

        $missing = $blocked
            ->diff($items->map(static fn (array $item): string => $item['ip']))
            ->map(static fn (string $ip): array => ['ip' => $ip, 'comment' => $project]);

        if ($stale->isNotEmpty()) {
            $list->remove($stale);
        }

        if ($missing->isNotEmpty()) {
            $list->add($missing);
        }

        $this->info("Added {$missing->count()}, removed {$stale->count()}.");
    }
}
