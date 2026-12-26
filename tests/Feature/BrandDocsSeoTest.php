<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Sdlc\WorkspaceManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandDocsSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_seo_metadata_sitemap_and_404(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('og:title', false)
            ->assertSee('favicon.svg', false)
            ->assertSee('application/ld+json', false)
            ->assertHeaderMissing('X-Robots-Tag');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>', false)
            ->assertSee('/features', false)
            ->assertSee('/how-it-works', false)
            ->assertDontSee('/dashboard', false);

        foreach (['/features', '/how-it-works', '/docs', '/security', '/privacy', '/terms', '/changelog', '/contact'] as $path) {
            $this->get($path)->assertOk()->assertSee('TenMin');
        }

        // Private routes must emit X-Robots-Tag: noindex, nofollow
        $this->get('/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/register')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get('/dashboard')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/sdlc')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Custom styled 404
        $this->get('/non-existent-page-check')
            ->assertNotFound()
            ->assertSee('Page not found');
    }

    public function test_sdlc_auto_branding_custom_readme_and_single_element_regen(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $res = $this->postJson('/api/projects', [
            'name' => 'Orbit Notes',
            'prompt' => 'Build a fast minimalist markdown notes landing page for developers.',
            'mode' => 'autonomous',
            'stack' => 'static-html',
        ])->assertCreated();

        $project = Project::findOrFail($res->json('project.id'));

        try {
            // Advance remaining autonomous tasks through P5 QA (P1-P4 ran on create)
            $this->postJson("/api/projects/{$project->id}/resume")->assertOk();
            $wm = app(WorkspaceManager::class);

            // Auto-branding & SEO artifacts physically created
            $logo = $wm->readFile($project, 'public/assets/branding/logo.svg');
            $this->assertNotNull($logo);
            $this->assertStringContainsString('<svg', $logo);
            $this->assertNotNull($wm->readFile($project, 'public/favicon.svg'));
            $this->assertNotNull($wm->readFile($project, 'docs/branding/guidelines.md'));

            // Customized README.md reflects actual stack & links
            $readme = (string) $wm->readFile($project, 'README.md');
            $this->assertStringContainsString('Orbit Notes', $readme);
            $this->assertStringContainsString('static-html', $readme);
            $this->assertStringContainsString('docs/branding/guidelines.md', $readme);

            // Tier 1 QA verifies SVG, SEO meta & README links cleanly
            $qa = (string) $wm->readFile($project, 'docs/qa/report.md');
            $this->assertStringContainsString('brand-svg', $qa);
            $this->assertStringContainsString('seo-meta', $qa);
            $this->assertStringContainsString('readme-links', $qa);

            // Single-element brand regeneration works without rebuilding project
            $before = json_decode((string) $wm->readFile($project, 'docs/branding/brand.json'), true);
            $regen = $this->postJson("/api/projects/{$project->id}/brand/regenerate", [
                'element' => 'palette',
            ])->assertOk();
            $after = $regen->json('brand');
            $this->assertNotSame($before['palette']['accent'] ?? '', $after['palette']['accent'] ?? '');
            $this->assertSame($before['name'], $after['name']);

            // Validation rejects invalid element name
            $this->postJson("/api/projects/{$project->id}/brand/regenerate", [
                'element' => 'invalid',
            ])->assertStatus(422);

            // Cross-user IDOR blocked on brand regeneration
            $other = User::factory()->create();
            $this->actingAs($other);
            $this->postJson("/api/projects/{$project->id}/brand/regenerate", [
                'element' => 'logo',
            ])->assertForbidden();
        } finally {
            app(WorkspaceManager::class)->deleteWorkspace($project);
        }
    }
}
