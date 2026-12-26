<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Sdlc\PagePlanner;
use App\Sdlc\WorkspaceManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiPageSdlcTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_planner_parses_counts_clamps_max_and_supports_custom_list(): void
    {
        $single = PagePlanner::plan('Build a clean portfolio landing page', 'portfolio');
        $this->assertCount(1, $single);

        $twentyTwo = PagePlanner::plan('Build a 22 page SaaS website with clear docs', 'saas');
        $this->assertCount(22, $twentyTwo);
        $this->assertSame('public/index.html', $twentyTwo[0]['file']);
        $this->assertContains('contact', array_column($twentyTwo, 'slug'));

        $clamped = PagePlanner::plan('Build a 45 page enterprise site', 'saas');
        $this->assertCount(PagePlanner::MAX_PAGES, $clamped);

        $custom = PagePlanner::plan('Build a studio site. pages: Home, About, Work, Pricing, Contact', 'business');
        $this->assertCount(5, $custom);
        $this->assertSame(['home', 'about', 'work', 'pricing', 'contact'], array_column($custom, 'slug'));
    }

    public function test_22_page_autonomous_build_via_resumable_step_endpoint(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);

        $res = $this->postJson('/api/projects', [
            'name' => 'Apex SaaS',
            'prompt' => 'Build a 22 page SaaS website with docs, pricing, security, and contact.',
            'mode' => 'autonomous',
            'stack' => 'static-html',
            'page_count' => 22,
        ])->assertCreated();

        $project = Project::findOrFail($res->json('project.id'));

        try {
            $this->assertSame(22, $project->prompt_analysis['page_count']);

            // Step through remaining tasks in serverless-safe chunks until P6 deployment gate
            $guard = 0;
            while ($project->fresh()->status === 'in_progress' && $guard < 30) {
                $this->postJson("/api/projects/{$project->id}/step")->assertOk();
                $guard++;
            }

            $project->refresh();
            $this->assertSame('waiting_for_user_input', $project->status);
            $this->assertSame(6, $project->current_phase);

            $wm = app(WorkspaceManager::class);
            foreach ($project->prompt_analysis['pages'] as $page) {
                $html = $wm->readFile($project, $page['file']);
                $this->assertNotNull($html, "Missing generated page: {$page['file']}");
                $this->assertStringContainsString('<title>', $html);
                $this->assertStringContainsString('name="description"', $html);
            }

            $sitemap = (string) $wm->readFile($project, 'public/sitemap.xml');
            $this->assertStringContainsString('index.html', $sitemap);
            $this->assertStringContainsString('contact.html', $sitemap);

            $qa = (string) $wm->readFile($project, 'docs/qa/report.md');
            $this->assertStringContainsString('seo-meta', $qa);
            $this->assertStringContainsString('multipage-links', $qa);
            $this->assertStringContainsString('Validated unique <title> and meta description across 22 HTML page(s).', $qa);
            $this->assertStringContainsString('All internal HTML links across 22 page(s) resolve cleanly.', $qa);

            // Cross-user IDOR blocked on /step
            $this->actingAs($other);
            $this->postJson("/api/projects/{$project->id}/step")->assertForbidden();
        } finally {
            app(WorkspaceManager::class)->deleteWorkspace($project);
        }
    }
}
