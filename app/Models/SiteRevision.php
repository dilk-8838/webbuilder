<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteRevision extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'site_id',
        'document',
        'is_published',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'document' => 'array',
            'is_published' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
