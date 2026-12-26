<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'site_id', 'name', 'prompt', 'project_type', 'complexity',
        'mode', 'status', 'selected_stack', 'current_phase', 'progress_pct',
        'tokens_used', 'estimated_cost_usd', 'prompt_analysis', 'memory_summary',
        'paused_at', 'cancelled_at', 'deployed_at', 'deployed_url',
    ];

    protected function casts(): array
    {
        return [
            'prompt_analysis' => 'array',
            'memory_summary' => 'array',
            'paused_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'deployed_at' => 'datetime',
            'estimated_cost_usd' => 'decimal:4',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function phases(): HasMany { return $this->hasMany(ProjectPhase::class)->orderBy('phase_number'); }
    public function tasks(): HasMany { return $this->hasMany(ProjectTask::class)->orderBy('id'); }
    public function artifacts(): HasMany { return $this->hasMany(ProjectArtifact::class)->orderBy('phase_number')->orderByDesc('version'); }
    public function requirements(): HasMany { return $this->hasMany(ProjectRequirement::class)->orderBy('req_id'); }
    public function files(): HasMany { return $this->hasMany(ProjectFile::class)->orderBy('rel_path'); }
    public function checkpoints(): HasMany { return $this->hasMany(ProjectCheckpoint::class)->orderByDesc('id'); }
    public function defects(): HasMany { return $this->hasMany(ProjectDefect::class)->orderBy('defect_id'); }
    public function events(): HasMany { return $this->hasMany(ProjectEvent::class)->orderBy('id'); }
}
