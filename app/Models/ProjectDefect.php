<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDefect extends Model
{
    protected $fillable = [
        'project_id', 'defect_id', 'severity', 'req_id', 'description',
        'root_cause', 'fix_summary', 'status',
    ];

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
}
