<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectRequirement extends Model
{
    protected $fillable = [
        'project_id', 'req_id', 'category', 'priority', 'description',
        'acceptance_criteria', 'design_ref', 'file_ref', 'test_ref', 'status',
    ];

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
}
