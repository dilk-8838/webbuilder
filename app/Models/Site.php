<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'category',
        'status',
        'draft_document',
        'published_document',
        'published_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'draft_document' => 'array',
            'published_document' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /** @return HasMany<SiteRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(SiteRevision::class);
    }

    /** @return HasMany<FormSubmission, $this> */
    public function formSubmissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class)->latest();
    }

    /** @return HasMany<AiJob, $this> */
    public function aiJobs(): HasMany
    {
        return $this->hasMany(AiJob::class)->latest();
    }

    /** @return HasMany<SiteAsset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(SiteAsset::class)->latest();
    }

    /** @return HasMany<PaymentIntegration, $this> */
    public function paymentIntegrations(): HasMany
    {
        return $this->hasMany(PaymentIntegration::class);
    }
}
