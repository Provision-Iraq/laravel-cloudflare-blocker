<?php

declare(strict_types=1);

return [

    // Unique name of this project, such as "panel". It is saved as the comment of
    // each item in the Cloudflare list, so projects sharing a list only remove their
    // own items. Changing it later leaves the old items in the list.
    'project' => env('CLOUDFLARE_BLOCKER_PROJECT'),

    // Cloudflare API token with the "Account Filter Lists Edit" permission only.
    'api_token' => env('CLOUDFLARE_API_TOKEN'),

    // ID of the Cloudflare account that owns the list.
    'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),

    // ID (not the name) of the Cloudflare IP list used by the WAF rule.
    'list_id' => env('CLOUDFLARE_BLOCKED_IPS_LIST_ID'),

    // How many hours a block lasts when block() is called without "until".
    // Scanner paths always use this value.
    'block_hours' => 24,

    // Most IPs this project keeps in the Cloudflare list. When there are more, the
    // blocks that end last are kept. Cloudflare allows 10,000 items per account on the
    // Free, Pro and Business plans, shared by all lists and projects.
    'max_items' => 2000,

    // IPs or ranges that are never blocked. Add your office and servers here, such as
    // '203.0.113.10' or '198.51.100.0/24'. Private networks are always protected and do
    // not need to be listed.
    'never_block' => [
        // Cloudflare's own IPs, from https://www.cloudflare.com/ips. Keep them: blocking
        // one of them can block many visitors.
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ],

    // Paths your project never uses but scanners ask for. Used only when you add the
    // BlockScannerPaths middleware to bootstrap/app.php: a request to any of them then
    // gets a 404 and its IP is blocked. Write them without a leading slash; * matches
    // anything.
    'scanner_paths' => [
        '.env*',
        '.git/*',
        '.aws/*',
        'wp-admin*',
        'wp-login.php',
        'xmlrpc.php',
        'phpmyadmin*',
        'phpinfo.php',
        'vendor/phpunit/*',
    ],

];
