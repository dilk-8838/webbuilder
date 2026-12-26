<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectTask extends Model
{
    protected $fillable = [
        'project_id', 'phase_id', 'task_key', 'specialist', 'title',
        'status', 'depends_on', 'attempt_count', 'max_attempts',
        'tokens_used', 'last_error', 'result_summary',
    ];

    protected function casts(): array
    {
        return [
            'depends_on' => 'array',
            'result_summary' => 'array',
        ];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function phase(): BelongsTo { return $this->belongsTo(ProjectPhase::class, 'phase_id'); }
}
