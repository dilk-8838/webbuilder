<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectCheckpoint;
use App\Models\ProjectTask;
use App\Sdlc\BrandGenerator;
use App\Sdlc\Orchestrator;
use App\Sdlc\ReadmeGenerator;
use App\Sdlc\WorkspaceManager;
use App\Services\SiteValidator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SdlcProjectController extends Controller
{
    public function index(Request $request): View
    {
        $projects = Project::where('user_id', (int) $request->user()->id)
            ->latest('updated_at')
            ->get();

        return view('sdlc.index', ['projects' => $projects]);
    }

    public function studio(Project $project): View
    {
        $this->authorizeProject($project);
        $project->load(['phases.tasks', 'artifacts', 'requirements', 'files', 'defects', 'checkpoints:id,project_id,label,phase_number,changed_files,created_at']);

        return view('sdlc.studio', ['project' => $project]);
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $projects = Project::where('user_id', (int) $request->user()->id)
            ->latest('updated_at')
            ->get();

        return response()->json(['projects' => $projects]);
    }

    public function store(Request $request, Orchestrator $orchestrator): RedirectResponse|JsonResponse
    {
        @set_time_limit(120);

        $data = $request->validate([
            'prompt' => 'required|string|min:8|max:2000',
            'name' => 'nullable|string|max:80',
            'mode' => 'nullable|in:autonomous,guided,manual',
            'stack' => 'nullable|in:static-html,laravel-sqlite,react-vite',
            'page_count' => 'nullable|integer|min:1|max:25',
        ]);

        $project = $orchestrator->createProject(
            $request->user(),
            $data['prompt'],
            $data['name'] ?? null,
            $data['mode'] ?? 'guided',
            $data['stack'] ?? null,
            isset($data['page_count']) ? (int) $data['page_count'] : null,
        );

        // Kick off Phase 1 immediately so the workspace physically exists right away.
        $project = $orchestrator->advance($project, 6);

        if ($request->expectsJson()) {
            return response()->json(['project' => $project], 201);
        }

        return redirect()->route('sdlc.studio', $project);
    }

    public function show(Project $project): JsonResponse
    {
        $this->authorizeProject($project);
        $project->load([
            'phases.tasks',
            'artifacts',
            'requirements',
            'files',
            'defects',
            'checkpoints:id,project_id,label,phase_number,changed_files,created_at',
        ]);

        return response()->json(['project' => $project]);
    }

    public function events(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProject($project);
        $since = (int) $request->query('since', 0);

        $events = $project->events()
            ->when($since > 0, fn ($q) => $q->where('id', '>', $since))
            ->limit(100)
            ->get();

        return response()->json([
            'events' => $events,
            'status' => $project->status,
            'current_phase' => $project->current_phase,
            'progress_pct' => $project->progress_pct,
            'tokens_used' => $project->tokens_used,
            'estimated_cost_usd' => (float) $project->estimated_cost_usd,
        ]);
    }

    public function pause(Project $project, Orchestrator $orchestrator): JsonResponse
    {
        $this->authorizeProject($project);

        return response()->json(['project' => $orchestrator->pause($project)]);
    }

    public function resume(Project $project, Orchestrator $orchestrator): JsonResponse
    {
        @set_time_limit(120);
        $this->authorizeProject($project);

        return response()->json(['project' => $orchestrator->resume($project)]);
    }

    public function step(Project $project, Orchestrator $orchestrator): JsonResponse
    {
        @set_time_limit(60);
        $this->authorizeProject($project);

        // Executes at most 2 runnable tasks per HTTP request so 20-25 page builds never time out on serverless hosts.
        return response()->json(['project' => $orchestrator->advance($project, 2)]);
    }

    public function cancel(Project $project, Orchestrator $orchestrator): JsonResponse
    {
        $this->authorizeProject($project);

        return response()->json(['project' => $orchestrator->cancel($project)]);
    }

    public function approvePhase(Project $project, int $phase, Orchestrator $orchestrator): JsonResponse
    {
        @set_time_limit(120);
        $this->authorizeProject($project);
        abort_if($phase < 1 || $phase > 7, 404);

        return response()->json(['project' => $orchestrator->approvePhase($project, $phase)]);
    }

    public function retryTask(Project $project, ProjectTask $task, Orchestrator $orchestrator): JsonResponse
    {
        @set_time_limit(120);
        $this->authorizeProject($project);
        abort_if($task->project_id !== $project->id, 404);

        return response()->json(['project' => $orchestrator->retryTask($project, $task)]);
    }

    public function fileContent(Request $request, Project $project, WorkspaceManager $workspace): JsonResponse
    {
        $this->authorizeProject($project);
        $rel = (string) $request->query('path', '');
        try {
            $content = $workspace->readFile($project, $rel);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }

        if ($content === null) {
            return response()->json(['error' => 'File not found.'], 404);
        }

        return response()->json(['path' => $rel, 'content' => $content]);
    }

    public function applyChange(Request $request, Project $project, Orchestrator $orchestrator): JsonResponse
    {
        @set_time_limit(120);
        $this->authorizeProject($project);

        $data = $request->validate([
            'instruction' => 'required|string|min:5|max:2000',
        ]);

        $result = $orchestrator->applyChangeRequest($project, $data['instruction']);

        return response()->json($result);
    }

    public function regenerateBrand(
        Request $request,
        Project $project,
        BrandGenerator $brandGenerator,
        ReadmeGenerator $readmeGenerator,
        Orchestrator $orchestrator,
    ): JsonResponse {
        @set_time_limit(60);
        $this->authorizeProject($project);

        $data = $request->validate([
            'element' => 'required|in:name,tagline,logo,palette,typography',
        ]);

        $result = $brandGenerator->regenerateElement($project, $data['element']);
        $readmeGenerator->generate($project);
        $orchestrator->logEvent($project, 7, 'ui_ux_designer', 'info', "Regenerated brand {$data['element']} without rebuilding the whole project.");

        return response()->json($result);
    }

    public function restoreCheckpoint(Project $project, ProjectCheckpoint $checkpoint, WorkspaceManager $workspace, Orchestrator $orchestrator): JsonResponse
    {
        $this->authorizeProject($project);
        abort_if($checkpoint->project_id !== $project->id, 404);

        $count = $workspace->restoreCheckpoint($project, $checkpoint);
        $orchestrator->logEvent($project, 7, 'orchestrator', 'warn', "Restored checkpoint #{$checkpoint->id} ({$count} file(s)).");

        return response()->json(['ok' => true, 'restored_files' => $count]);
    }

    public function export(Project $project, WorkspaceManager $workspace): BinaryFileResponse
    {
        $this->authorizeProject($project);
        $zipPath = $workspace->exportZip($project);
        $slug = SiteValidator::slugify($project->name, 'project');

        return response()->download($zipPath, "{$slug}-sdlc.zip", [
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }

    public function deploy(Request $request, Project $project, Orchestrator $orchestrator): JsonResponse
    {
        $this->authorizeProject($project);
        $data = $request->validate([
            'confirm_publish' => 'required|accepted',
        ]);
        unset($data);

        $orchestrator->logEvent($project, 6, 'devops_engineer', 'info', 'Deployment authorized by user. Export ZIP or connect Railway/Render/Fly.io host to publish live.');

        return response()->json([
            'status' => 'authorized_awaiting_host',
            'message' => 'Deployment approved. No external server is connected yet — download the ZIP package or connect Railway/Render/Fly.io to publish live.',
        ], 202);
    }

    public function destroy(Project $project, WorkspaceManager $workspace): RedirectResponse|JsonResponse
    {
        $this->authorizeProject($project);
        $workspace->deleteWorkspace($project);
        $project->delete();

        if (request()->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('sdlc.index')->with('status', 'SDLC project deleted.');
    }

    private function authorizeProject(Project $project): void
    {
        abort_unless(
            auth()->check() && (int) $project->user_id === (int) auth()->id(),
            403,
            'You do not have access to this SDLC project.',
        );
    }
}
