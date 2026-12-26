<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Sdlc\ComplexityClassifier;
use App\Sdlc\WorkspaceManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SdlcEngineTest extends TestCase
{
    use RefreshDatabase;

    private function cleanup(Project $project): void
    {
        app(WorkspaceManager::class)->deleteWorkspace($project);
    }

    public function test_complexity_classifier_adapts_stack_and_modules(): void
    {
        $simple = ComplexityClassifier::analyze('Build a minimal personal developer portfolio');
        $this->assertSame('portfolio', $simple['project_type']);
        $this->assertSame('simple', $simple['complexity']);
        $this->assertSame('static-html', $simple['selected_stack']);

        $advanced = ComplexityClassifier::analyze('Build a SaaS booking platform with login, admin dashboard, and Razorpay payments');
        $this->assertSame('advanced', $advanced['complexity']);
        $this->assertSame('laravel-sqlite', $advanced['selected_stack']);
        $this->assertTrue($advanced['needs_auth']);
        $this->assertTrue($advanced['needs_payments']);

        $enterprise = ComplexityClassifier::analyze('Build an enterprise multi-vendor marketplace');
        $this->assertSame('enterprise', $enterprise['complexity']);
    }

    public function test_full_7_phase_guided_lifecycle_with_gates_files_qa_and_export(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Create guided project — executes Phase 1 and stops at approval gate!
        $res = $this->postJson('/api/projects', [
            'name' => 'Nova Launch',
            'prompt' => 'Build a modern portfolio landing page for a frontend engineer.',
            'mode' => 'guided',
            'stack' => 'static-html',
        ])->assertCreated();

        $project = Project::findOrFail($res->json('project.id'));

        try {
            $this->assertSame('waiting_for_user_input', $project->status);
            $this->assertSame(1, $project->current_phase);
            $this->assertGreaterThan(0, $project->files()->count());

            // Physical workspace files exist on disk!
            $wm = app(WorkspaceManager::class);
            $this->assertNotNull($wm->readFile($project, 'docs/planning/overview.md'));
            $this->assertNotNull($wm->readFile($project, 'public/index.html'));

            // Approve P1 -> P2 -> P3 -> runs P4 & P5 -> stops at P6 deployment approval gate
            $this->postJson("/api/projects/{$project->id}/phases/1/approve")->assertOk();
            $this->postJson("/api/projects/{$project->id}/phases/2/approve")->assertOk();
            $this->postJson("/api/projects/{$project->id}/phases/3/approve")->assertOk();

            $project->refresh();
            $this->assertSame('waiting_for_user_input', $project->status);
            $this->assertSame(6, $project->current_phase);
            $this->assertGreaterThanOrEqual(6, $project->requirements()->count());

            // Honest QA report marks Tier 2 browser/runtime checks as skipped_with_reason
            $qaReport = $wm->readFile($project, 'docs/qa/report.md');
            $this->assertStringContainsString('skipped_with_reason', (string) $qaReport);

            // Approve P6 -> completes P7 project memory!
            $this->postJson("/api/projects/{$project->id}/phases/6/approve")->assertOk();
            $project->refresh();
            $this->assertSame(100, $project->progress_pct);
            $this->assertSame('completed', $project->status);

            // Phase 7 natural-language change creates checkpoint + regression report
            $change = $this->postJson("/api/projects/{$project->id}/changes", [
                'instruction' => 'Highlight responsive speed and dark glass aesthetics.',
            ])->assertOk();
            $cpId = $change->json('checkpoint_id');
            $this->assertNotNull($cpId);

            // Restore checkpoint cleanly
            $this->postJson("/api/projects/{$project->id}/checkpoints/{$cpId}/restore")
                ->assertOk();

            // Studio UI & Events stream work
            $this->get("/sdlc/{$project->id}")->assertOk()->assertSee('Nova Launch');
            $this->getJson("/api/projects/{$project->id}/events")->assertOk()->assertJsonPath('progress_pct', 100);

            // Secret-stripped ZIP export excludes real .env
            $wm->writeFile($project, '.env', 'APP_KEY=secret_should_never_export');
            $zipRes = $this->get("/api/projects/{$project->id}/export")->assertOk();
            $tmpZip = $zipRes->baseResponse->getFile()->getPathname();
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($tmpZip) === true);
            $this->assertFalse($zip->locateName('.env') !== false);
            $this->assertTrue($zip->locateName('public/index.html') !== false);
            $zip->close();

            // Explicit deployment authorization gate requires confirm_publish
            $this->postJson("/api/projects/{$project->id}/deploy", [])->assertStatus(422);
            $this->postJson("/api/projects/{$project->id}/deploy", ['confirm_publish' => true])->assertStatus(202);
        } finally {
            $this->cleanup($project);
        }
    }

    public function test_workspace_isolation_and_idor_protection(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);

        $res = $this->postJson('/api/projects', [
            'name' => 'Private SDLC',
            'prompt' => 'Build an internal admin dashboard with authentication.',
            'mode' => 'manual',
        ])->assertCreated();

        $project = Project::findOrFail($res->json('project.id'));

        try {
            // Path traversal blocked
            $this->getJson("/api/projects/{$project->id}/files/content?path=../../.env")
                ->assertStatus(400);

            // Pause / resume / cancel work for owner
            $this->postJson("/api/projects/{$project->id}/pause")->assertOk();
            $this->postJson("/api/projects/{$project->id}/cancel")->assertOk()->assertJsonPath('project.status', 'cancelled');

            // Cross-user IDOR blocked (403)
            $this->actingAs($other);
            $this->get("/sdlc/{$project->id}")->assertForbidden();
            $this->getJson("/api/projects/{$project->id}")->assertForbidden();
            $this->getJson("/api/projects/{$project->id}/events")->assertForbidden();
            $this->get("/api/projects/{$project->id}/export")->assertForbidden();
            $this->postJson("/api/projects/{$project->id}/changes", ['instruction' => 'Steal project'])->assertForbidden();
            $this->deleteJson("/api/projects/{$project->id}")->assertForbidden();
        } finally {
            $this->cleanup($project);
        }
    }
}
