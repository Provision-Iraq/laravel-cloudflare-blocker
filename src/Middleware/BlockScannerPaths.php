<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use ProvisionIraq\CloudflareBlocker\CloudflareBlocker;
use Symfony\Component\HttpFoundation\Response;

final readonly class BlockScannerPaths
{
    public function __construct(private CloudflareBlocker $blocker) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is(config()->array('cloudflare-blocker.scanner_paths'))) {
            return $next($request);
        }

        $ip = $request->ip();

        if ($ip !== null && $request->header('Sec-Fetch-Site') !== 'cross-site') {
            $this->blocker->block($ip);
        }

        return new HttpResponse(status: Response::HTTP_NOT_FOUND);
    }
}
