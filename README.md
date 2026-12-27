# Laravel Cloudflare Blocker

Block IP addresses at Cloudflare from any Laravel project.

Requires PHP 8.5 and Laravel 13.

```
Facade or scanner middleware -> blocked_ips table -> cloudflare-blocker:sync -> Cloudflare IP list -> WAF rule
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
    { "type": "git", "url": "git@github.com:Provision-Iraq/laravel-cloudflare-blocker.git" }
]
```

The repository is private, so your machine and the server each need an SSH key that can read it. On the server, use a read-only deploy key. Keep the type `git`: with `vcs`, Composer downloads from the GitHub API and needs a token.

```bash
composer require "provision-iraq/laravel-cloudflare-blocker:^1.0"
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

The project must also have `TrustProxies` configured for Cloudflare, so `$request->ip()` is the visitor's IP.

## Sync

The package only registers this command. It never runs by itself:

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

Any request to a path in `scanner_paths`, such as `/.env` or `/wp-login.php`, gets a 404 and its IP is blocked. Set `scanner_paths` to an empty array to turn this off.

## Configuration

```bash
php artisan vendor:publish --tag=cloudflare-blocker-config
```

| Key | Meaning |
|---|---|
| `project` | Unique name of this project. It is saved as the comment of each list item. |
| `block_hours` | How long a block lasts when `until` is not given. |
| `max_items` | Most IPs this project sends. Those that end last are kept. Cloudflare allows 10,000 per account on the Free, Pro and Business plans. |
| `never_block` | IPs or ranges that are never blocked. Add your office here, and keep the Cloudflare ranges it already has. |
| `scanner_paths` | Paths that block the visitor. |

Private networks are never blocked, even when `never_block` is empty.

## Several projects, one list

Projects on the same Cloudflare account can share one list. Each project removes only the items that carry its own name, so give every project a different `CLOUDFLARE_BLOCKER_PROJECT`. An IP blocked by one project is blocked on every domain that uses the rule.
