<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteBuilderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_generate_edit_publish_contact_export_and_delete(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // 1. Landing page loads
        $this->get('/')->assertOk()->assertSee('TenMin');

        // 2. Generate site from brief (stored in SQLite)
        $gen = $this->postJson('/sites/generate', [
            'category' => 'local-business',
            'business_name' => 'Harbor Roasters',
            'description' => 'Small-batch coffee roasted every Tuesday and delivered fresh.',
            'tone' => 'warm',
            'preset_id' => 'terracotta-studio',
        ]);
        $gen->assertCreated()->assertJsonPath('site.name', 'Harbor Roasters');

        $site = Site::firstOrFail();
        $this->assertSame('draft', $site->status);
        $this->assertSame('harbor-roasters', $site->slug);

        // 3. Unpublished site returns 404
        $this->get("/sites/{$site->slug}")->assertNotFound();

        // 4. Draft auto-save updates document
        $doc = $site->draft_document;
        $doc['seo']['title'] = 'Harbor Roasters — Fresh Weekly Coffee';
        $this->patchJson("/api/sites/{$site->id}/draft", [
            'document' => $doc,
            'slug' => 'harbor-coffee',
        ])->assertOk()->assertJsonPath('slug', 'harbor-coffee');

        $site->refresh();
        $this->assertSame('harbor-coffee', $site->slug);

        // 5. Publish creates immutable snapshot & revision
        $this->postJson("/api/sites/{$site->id}/publish")
            ->assertOk()
            ->assertJsonPath('status', 'published')
            ->assertJsonPath('live_path', '/sites/harbor-coffee');

        $this->assertDatabaseHas('site_revisions', [
            'site_id' => $site->id,
            'is_published' => true,
        ]);

        // 6. Live site renders published snapshot
        $this->get('/sites/harbor-coffee')
            ->assertOk()
            ->assertSee('Harbor Roasters');

        // 7. Modifying draft does NOT mutate live published snapshot
        $draftV2 = $site->fresh()->draft_document;
        $draftV2['pages'][0]['sections'][1]['props']['headline'] = 'Draft-only secret headline';
        $this->patchJson("/api/sites/{$site->id}/draft", ['document' => $draftV2])->assertOk();
        $this->get('/sites/harbor-coffee')->assertDontSee('Draft-only secret headline');

        // 8. Contact form stores submission in SQLite
        $this->post('/live/harbor-coffee/contact', [
            'name' => 'Samira',
            'email' => 'samira@example.com',
            'message' => 'Can I order beans for our office?',
        ])->assertRedirect('/sites/harbor-coffee#contact');

        $this->assertDatabaseHas('form_submissions', [
            'site_id' => $site->id,
            'email' => 'samira@example.com',
        ]);

        // 9. Export downloads standalone HTML
        $export = $this->get("/sites/{$site->id}/export");
        $export->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="harbor-coffee.html"');
        $this->assertStringContainsString('Harbor Roasters', $export->getContent());

        // 10. Editor & Dashboard render cleanly
        $this->get("/editor/{$site->id}")->assertOk()->assertSee('Harbor Roasters');
        $this->get('/dashboard')->assertOk()->assertSee('samira@example.com');

        // 11. Delete cascades revisions & submissions
        $this->delete("/sites/{$site->id}")->assertRedirect('/dashboard');
        $this->assertDatabaseCount('sites', 0);
        $this->assertDatabaseCount('site_revisions', 0);
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_rewrite_endpoint_returns_rewritten_text(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $site = Site::create([
            'user_id' => $user->id,
            'name' => 'Test',
            'slug' => 'test-site',
            'category' => 'saas',
            'status' => 'draft',
            'draft_document' => (new \App\Services\SiteGenerator)->buildDeterministic([
                'business_name' => 'Test',
                'description' => 'Testing rewrite endpoint.',
            ]),
        ]);

        $this->postJson("/api/sites/{$site->id}/rewrite", [
            'text' => 'We leverage synergy to commence.',
            'mode' => 'clearer',
        ])->assertOk()->assertJson(['text' => 'We use tool to start.']);
    }
}
