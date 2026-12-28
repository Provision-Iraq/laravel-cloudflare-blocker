<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker\Exceptions;

use RuntimeException;

final class CloudflareOperationFailed extends RuntimeException
{
    public static function because(string $reason): self
    {
        return new self('Cloudflare could not update the list: '.($reason === '' ? 'no reason given' : $reason));
    }
}
