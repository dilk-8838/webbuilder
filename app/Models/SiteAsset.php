<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteAsset extends Model
{
    protected $fillable = [
        'site_id',
        'disk',
        'path',
        'url',
        'original_name',
        'mime_type',
        'size_bytes',
    ];

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
