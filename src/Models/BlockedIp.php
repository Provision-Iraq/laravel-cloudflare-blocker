<?php

declare(strict_types=1);

namespace ProvisionIraq\CloudflareBlocker\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * @property int $id
 * @property string $ip
 * @property CarbonImmutable $expires_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['ip', 'expires_at'])]
#[Table(name: 'blocked_ips')]
final class BlockedIp extends Model
{
    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }
}
