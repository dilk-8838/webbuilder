<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectArtifact extends Model
{
    protected $fillable = [
        'project_id', 'phase_number', 'kind', 'version', 'format', 'content',
    ];

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
}
