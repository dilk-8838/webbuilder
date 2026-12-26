<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectFile extends Model
{
    protected $fillable = [
        'project_id', 'rel_path', 'sha256', 'module', 'size_bytes', 'version', 'source',
    ];

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
}
