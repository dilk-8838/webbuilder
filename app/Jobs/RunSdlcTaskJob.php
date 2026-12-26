<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Project;
use App\Sdlc\Orchestrator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunSdlcTaskJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public readonly string $projectId) {}

    public function handle(Orchestrator $orchestrator): void
    {
        $project = Project::find($this->projectId);
        if (! $project) {
            return;
        }

        $orchestrator->advance($project, 6);
    }
}
