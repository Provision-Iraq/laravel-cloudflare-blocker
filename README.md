# Laravel Cloudflare Blocker

Block IP addresses at Cloudflare from any Laravel project.

Requires PHP 8.4 or later and Laravel 13.

```
Facade or optional scanner middleware -> blocked_ips table -> cloudflare-blocker:sync -> Cloudflare IP list -> WAF rule
```

A block ends by itself after `block_hours`, or at the time you choose. `unblock()` ends it earlier.

## Cloudflare setup

1. Create an IP list named `app_blocked_ips`.
2. In every domain, add a custom rule with the action **Block**: `ip.src in $app_blocked_ips`
3. Create an API token with the **Account Filter Lists Edit** permission only.
4. Allow only Cloudflare to reach your server. Otherwise the block can be bypassed.

## Installation

Add the repository to the project's `composer.json`:

```json
"repositories": [
    { "type": "git", "url": "https://github.com/Provision-Iraq/laravel-cloudflare-blocker.git" }
]
```

```bash
composer require "provision-iraq/laravel-cloudflare-blocker:^2.0"
```

Publish the config and the migration, then create the table:

```bash
php artisan vendor:publish --tag=cloudflare-blocker
```

```bash
php artisan migrate
```

To publish only one of them, use the tag `cloudflare-blocker-config` or `cloudflare-blocker-migrations`.

Add to `.env`:

```
CLOUDFLARE_BLOCKER_PROJECT=panel
CLOUDFLARE_API_TOKEN=
CLOUDFLARE_ACCOUNT_ID=
CLOUDFLARE_BLOCKED_IPS_LIST_ID=
```

The project must also have `TrustProxies` configured for Cloudflare, so `$request->ip()` is the visitor's IP. Trust only your real proxies, never `*`: otherwise a visitor can fake their IP and get someone else blocked.

Nothing else is turned on for you. Schedule the [sync](#sync), and add the [scanner middleware](#scanner-paths) if you want it.

Coming from version 1? Read [UPGRADE.md](UPGRADE.md).

## Sync

This command never runs by itself:

```bash
php artisan cloudflare-blocker:sync
```

It adds new blocks to Cloudflare and removes the ones that ended or were unblocked. Until it runs, nothing changes at Cloudflare.

To run it every minute, add it to the project's `bootstrap/app.php`:

```php
->withSchedule(function (Schedule $schedule): void {
    $schedule->command('cloudflare-blocker:sync')->everyMinute()->withoutOverlapping();
})
```

If Cloudflare refuses the update, the command fails and shows the reason. Cloudflare runs one update per account at a time, so the command waits and tries again for about 15 seconds when another project is syncing.

Laravel's scheduler must be running from cron: `* * * * * cd /path/to/project && php artisan schedule:run`

## Usage

```php
use ProvisionIraq\CloudflareBlocker\Facades\CloudflareBlocker;

CloudflareBlocker::block($ip);
CloudflareBlocker::block($ip, until: now()->addDays(7));
CloudflareBlocker::unblock($ip);
CloudflareBlocker::isBlocked($ip);
```

- `block()` returns `false` when the IP is protected and was not blocked.
- `unblock()` returns `false` when the IP was not blocked by this project.
- Blocking an IP again extends the block but never shortens it. To shorten it, call `unblock()` first.
- An invalid IP throws `InvalidArgumentException`.
- An IPv6 address is blocked with its whole `/64` range.
- The block reaches Cloudflare the next time the sync command runs. Stop the current request yourself, for example with `abort(403)`.

### Example: failed logins

```php
if (! Auth::attempt($credentials)) {
    $ip = (string) $request->ip();

    if (RateLimiter::increment('failed-logins:'.$ip, 3600) >= 30) {
        CloudflareBlocker::block($ip);
    }
}
```

## Scanner paths

This is off until you add the middleware to the project's `bootstrap/app.php`:

```php
use ProvisionIraq\CloudflareBlocker\Middleware\BlockScannerPaths;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(BlockScannerPaths::class);
})
```

Any request to a path in `scanner_paths`, such as `/.env` or `/wp-login.php`, then gets a 404 and its IP is blocked. Run the migration first.

Add it with `append()`, not to a route or a group: these paths have no route, so a route middleware never sees them.

A visitor sent by a link or an image on another site gets the 404 but is not blocked, so nobody can get your visitors blocked that way.

## Configuration

These settings are in `config/cloudflare-blocker.php`:

| Key | Meaning |
|---|---|
| `project` | Unique name of this project. It is saved as the comment of each list item. |
| `block_hours` | How long a block lasts when `until` is not given. |
| `max_items` | Most IPs this project sends. Those that end last are kept. Cloudflare allows 10,000 per account on the Free, Pro and Business plans. |
| `never_block` | IPs or ranges that are never blocked. Add your office here, and keep the Cloudflare ranges it already has. |
| `scanner_paths` | Paths that block the visitor when the scanner middleware is on. |

Private networks are never blocked, even when `never_block` is empty.

## Several projects, one list

Projects on the same Cloudflare account can share one list. Each project removes only the items that carry its own name, so give every project a different `CLOUDFLARE_BLOCKER_PROJECT`. An IP blocked by one project is blocked on every domain that uses the rule.

## Development

```bash
composer install
```

```bash
composer test
```

This checks the code style with Pint, runs PHPStan, and runs the Pest tests. The tests never call Cloudflare.

Changes are listed in [CHANGELOG.md](CHANGELOG.md). To report a vulnerability, see [SECURITY.md](SECURITY.md).

## License

MIT. See [LICENSE](LICENSE).
