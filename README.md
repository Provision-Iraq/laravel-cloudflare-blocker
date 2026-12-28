# Laravel Cloudflare Blocker

Block IP addresses at Cloudflare from any Laravel project. Requires PHP 8.4+ and Laravel 13.

Blocks are saved in your database, and a scheduled command syncs them to a Cloudflare IP list.

## Installation

```bash
composer require provision-iraq/laravel-cloudflare-blocker
```

```bash
php artisan vendor:publish --tag=cloudflare-blocker
```

```bash
php artisan migrate
```

Add to `.env`:

```
CLOUDFLARE_BLOCKER_PROJECT=panel
CLOUDFLARE_API_TOKEN=
CLOUDFLARE_ACCOUNT_ID=
CLOUDFLARE_BLOCKED_IPS_LIST_ID=
```

Schedule the sync in `bootstrap/app.php`. Nothing reaches Cloudflare until it runs:

```php
->withSchedule(function (Schedule $schedule): void {
    $schedule->command('cloudflare-blocker:sync')->everyMinute()->withoutOverlapping();
})
```

> [!WARNING]
> Configure Laravel's `TrustProxies` with Cloudflare's IPs, never `*`. Otherwise a visitor can fake their IP and get someone else blocked.

## Cloudflare setup

1. Create an IP list named `app_blocked_ips`.
2. In every domain, add a custom rule with the action **Block**: `ip.src in $app_blocked_ips`
3. Create an API token with the **Account Filter Lists Edit** permission only.
4. Allow only Cloudflare to reach your server, so the block cannot be bypassed.

## Usage

```php
use ProvisionIraq\CloudflareBlocker\Facades\CloudflareBlocker;

CloudflareBlocker::block($ip);                              // false if the IP is protected
CloudflareBlocker::block($ip, until: now()->addDays(7));    // extends a block, never shortens it
CloudflareBlocker::unblock($ip);                            // false if it was not blocked
CloudflareBlocker::isBlocked($ip);
```

An IPv6 address is blocked with its whole `/64` range. An invalid IP throws `InvalidArgumentException`.

## Block scanners (optional)

Block any visitor who asks for a path such as `/.env` or `/wp-login.php`. Add the middleware in `bootstrap/app.php`:

```php
use ProvisionIraq\CloudflareBlocker\Middleware\BlockScannerPaths;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(BlockScannerPaths::class);
})
```

Use `append()`, not a route or a group: these paths have no route, so a route middleware never sees them.

## Configuration

In `config/cloudflare-blocker.php`:

| Key | Meaning |
|---|---|
| `project` | Unique name of this project. Projects can share one list, and each removes only its own IPs. |
| `block_hours` | How long a block lasts when `until` is not given. Default: 24. |
| `max_items` | Most IPs this project sends. Default: 2000. Cloudflare allows 10,000 per account on the Free, Pro and Business plans. |
| `never_block` | IPs or ranges that are never blocked. Add your office, and keep the Cloudflare ranges. Private networks are always protected. |
| `scanner_paths` | Paths that block the visitor when the middleware is on. |

## License

MIT. See [LICENSE](LICENSE).
