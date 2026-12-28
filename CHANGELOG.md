# Changelog

All notable changes to this package are listed here. Versions follow [Semantic Versioning](https://semver.org).

## Unreleased

### Fixed

- Remove links to an upgrade guide that does not exist.
- Shorten the README and install the package from Packagist.

## 2.0.0 - 2026-12-28

### Changed

- **Breaking:** the migration is no longer loaded from the package. Publish it with `vendor:publish`.
- **Breaking:** the `BlockScannerPaths` middleware is no longer added to every request. Add it in `bootstrap/app.php` to turn it on.
- The sync stops at once and shows Cloudflare's reason when an update fails.
- The sync tries again when Cloudflare answers 429 because another update is pending on the account.
- PHP 8.4 is allowed.

### Added

- The tags `cloudflare-blocker` (everything), `cloudflare-blocker-config` and `cloudflare-blocker-migrations`.
- The `CloudflareBlocker` facade alias.
- Tests, static analysis, code style checks and continuous integration.

### Fixed

- Every form of an IPv4 address written as IPv6, such as `::ffff:808:404`, is now treated as that IPv4 address.

## 1.0.3 and earlier

See the [commit history](https://github.com/Provision-Iraq/laravel-cloudflare-blocker/commits/1.0.3).
