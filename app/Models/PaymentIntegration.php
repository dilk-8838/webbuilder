<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentIntegration extends Model
{
    protected $fillable = [
        'site_id',
        'provider',
        'mode',
        'currency',
        'public_key',
        'secret_key',
        'webhook_secret',
        'status',
    ];

    // Never leak decrypted payment secrets in JSON responses or logs.
    protected $hidden = [
        'public_key',
        'secret_key',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'public_key' => 'encrypted',
            'secret_key' => 'encrypted',
            'webhook_secret' => 'encrypted',
        ];
    }

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return array<string, mixed> */
    public function toSafeArray(): array
    {
        $publicHint = null;
        if (is_string($this->public_key) && strlen($this->public_key) > 6) {
            $publicHint = substr($this->public_key, 0, 6).'••••'.substr($this->public_key, -4);
        }

        return [
            'id' => $this->id,
            'provider' => $this->provider,
            'mode' => $this->mode,
            'currency' => $this->currency,
            'status' => $this->status,
            'has_public_key' => ! empty($this->public_key),
            'has_secret_key' => ! empty($this->secret_key),
            'has_webhook_secret' => ! empty($this->webhook_secret),
            'public_key_hint' => $publicHint,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
