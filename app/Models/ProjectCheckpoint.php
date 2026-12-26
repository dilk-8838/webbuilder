<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectCheckpoint extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'project_id', 'label', 'phase_number', 'snapshot_files', 'changed_files', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_files' => 'array',
            'changed_files' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
}
