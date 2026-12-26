<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiBackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function fakeNvidiaConfig(): void
    {
        config([
            'services.ai.provider' => 'nvidia',
            'services.ai.api_key' => 'test-secret-never-exposed',
            'services.ai.base_url' => 'https://integrate.api.nvidia.com/v1',
            'services.ai.model' => 'qwen/qwen4-35b-a3b',
            'services.ai.timeout' => 15,
        ]);
    }

    public function test_ai_status_never_exposes_api_key(): void
    {
        $this->fakeNvidiaConfig();

        $res = $this->getJson('/api/ai/status')->assertOk();
        $res->assertJson([
            'configured' => true,
            'provider' => 'nvidia',
            'model' => 'qwen/qwen4-35b-a3b',
        ]);
        $this->assertStringNotContainsString('test-secret-never-exposed', $res->getContent());
    }

    public function test_nvidia_generate_and_ai_edit_and_section_and_logging(): void
    {
        $this->fakeNvidiaConfig();

        $fakeSiteDoc = (new \App\Services\SiteGenerator)->buildDeterministic([
            'category' => 'saas',
            'business_name' => 'PulseGrid',
            'description' => 'Live 3D metrics for engineering teams.',
            'tone' => 'bold',
        ]);
        $fakeSiteDoc['pages'][0]['sections'][1]['props']['headline'] = 'See every system in real 3D clarity.';

        $editedDoc = $fakeSiteDoc;
        $editedDoc['pages'][0]['sections'][1]['props']['headline'] = 'Luxury dark mode unlocked.';

        $fakeSection = [
            'id' => 'faq-ai1234',
            'type' => 'faq',
            'variant' => 'two-column',
            'props' => [
                'heading' => 'Delivery FAQ',
                'items' => [['question' => 'Fast setup?', 'answer' => 'Under 5 minutes.']],
            ],
        ];

        Http::fakeSequence()
            ->push(['choices' => [['message' => ['content' => json_encode($fakeSiteDoc)]]], 'usage' => ['total_tokens' => 512]], 200)
            ->push(['choices' => [['message' => ['content' => "```json\n".json_encode($editedDoc)."\n```"]]], 'usage' => ['total_tokens' => 420]], 200)
            ->push(['choices' => [['message' => ['content' => json_encode($fakeSection)]]], 'usage' => ['total_tokens' => 180]], 200)
            ->push(['choices' => [['message' => ['content' => 'Ship faster today.']]], 'usage' => ['total_tokens' => 24]], 200);

        $gen = $this->postJson('/sites/generate', [
            'category' => 'saas',
            'business_name' => 'PulseGrid',
            'description' => 'Live 3D metrics for engineering teams.',
            'tone' => 'bold',
        ])->assertCreated()->assertJsonPath('source', 'ai')->assertJsonPath('tokens_used', 512);

        $siteId = $gen->json('site.id');
        $site = Site::findOrFail($siteId);
        $this->assertSame('See every system in real 3D clarity.', $site->draft_document['pages'][0]['sections'][1]['props']['headline']);

        // AI Vibe Edit
        $this->postJson("/api/sites/{$siteId}/ai-edit", [
            'instruction' => 'Switch to a luxury dark headline.',
        ])->assertOk()->assertJsonPath('document.pages.0.sections.1.props.headline', 'Luxury dark mode unlocked.');

        // AI Section generation
        $this->postJson("/api/sites/{$siteId}/ai-section", [
            'type' => 'faq',
            'prompt' => 'Write a concise delivery FAQ.',
        ])->assertCreated()->assertJsonPath('source', 'ai')->assertJsonPath('section.type', 'faq');

        // AI Copy Rewrite
        $this->postJson("/api/sites/{$siteId}/rewrite", [
            'text' => 'We help your team ship much faster every day.',
            'mode' => 'punchier',
        ])->assertOk()->assertJson(['text' => 'Ship faster today.', 'source' => 'ai']);

        $this->assertDatabaseCount('ai_jobs', 4);
    }

    public function test_nvidia_invalid_json_falls_back_cleanly(): void
    {
        $this->fakeNvidiaConfig();

        Http::fake([
            'integrate.api.nvidia.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'not valid json at all']]],
            ], 200),
        ]);

        $res = $this->postJson('/sites/generate', [
            'category' => 'portfolio',
            'business_name' => 'Mira Studio',
            'description' => 'Creative 3D web design portfolio.',
            'tone' => 'clear',
        ])->assertCreated();

        $res->assertJsonPath('source', 'local-template');
        $this->assertDatabaseHas('ai_jobs', ['kind' => 'generate', 'status' => 'fallback']);
    }

    public function test_duplicate_revisions_restore_and_asset_upload_security(): void
    {
        Storage::fake('public');

        $gen = $this->postJson('/sites/generate', [
            'category' => 'local-business',
            'business_name' => 'Cedar Bakery',
            'description' => 'Warm sourdough baked fresh every morning.',
            'tone' => 'warm',
        ])->assertCreated();

        $site = Site::findOrFail($gen->json('site.id'));
        $firstRevisionId = $site->revisions()->firstOrFail()->id;

        // Publish creates revision #2
        $this->postJson("/api/sites/{$site->id}/publish")->assertOk();
        $this->getJson("/api/sites/{$site->id}/revisions")->assertOk()->assertJsonCount(2, 'revisions');

        // Duplicate site
        $dup = $this->postJson("/api/sites/{$site->id}/duplicate")->assertCreated();
        $this->assertNotSame($site->slug, $dup->json('site.slug'));
        $this->assertDatabaseCount('sites', 2);

        // Restore revision
        $this->postJson("/api/sites/{$site->id}/revisions/{$firstRevisionId}/restore")
            ->assertOk()
            ->assertJsonPath('restored_from', $firstRevisionId);

        // API index & detail
        $this->getJson('/api/sites')->assertOk()->assertJsonCount(2, 'sites');
        $this->getJson("/api/sites/{$site->id}")->assertOk()->assertJsonStructure(['site', 'revisions', 'submissions', 'assets', 'ai_jobs']);

        // Reject SVG (XSS risk) and PHP files
        $this->postJson("/api/sites/{$site->id}/assets", [
            'file' => UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml'),
        ])->assertStatus(422);

        // Accept real PNG image
        $upload = $this->postJson("/api/sites/{$site->id}/assets", [
            'file' => UploadedFile::fake()->image('hero.png', 640, 360),
        ])->assertCreated();

        $this->assertDatabaseHas('site_assets', ['site_id' => $site->id]);
        Storage::disk('public')->assertExists($upload->json('asset.path'));
    }

    public function test_generate_and_editor_upload_read_resume_and_photo_automatically(): void
    {
        Storage::fake('public');

        $resumeContent = "Alex Rivera\nFull-Stack Laravel Developer\nBuilt TenMin 3D Website Builder\nBuilt Fast SQLite REST APIs\nContact: alex@example.com";
        $resume = UploadedFile::fake()->createWithContent('resume.txt', $resumeContent);
        $photo = UploadedFile::fake()->image('portrait.png', 600, 600);

        $res = $this->post('/sites/generate', [
            'category' => 'saas',
            'tone' => 'clear',
            'business_name' => '',
            'description' => '',
            'attachments' => [$resume, $photo],
        ], ['Accept' => 'application/json'])->assertCreated();

        $res->assertJsonPath('uploaded_images', 1);
        $this->assertGreaterThan(50, $res->json('extracted_chars'));

        $site = Site::findOrFail($res->json('site.id'));
        $this->assertSame('portfolio', $site->category);
        $this->assertSame('Alex Rivera', $site->name);
        $this->assertDatabaseHas('site_assets', ['site_id' => $site->id, 'original_name' => 'portrait.png']);

        $hero = collect($site->draft_document['pages'][0]['sections'])->firstWhere('type', 'hero');
        $this->assertSame('split', $hero['variant']);
        $this->assertNotEmpty($hero['props']['imageUrl']);

        $contact = collect($site->draft_document['pages'][0]['sections'])->firstWhere('type', 'contact');
        $this->assertSame('alex@example.com', $contact['props']['email']);

        // Also test DOCX upload extraction via asset endpoint
        $docxTmp = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new \ZipArchive;
        $zip->open($docxTmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<w:document><w:body><w:p><w:r><w:t>Asha Verma</w:t></w:r></w:p><w:p><w:r><w:t>asha@portfolio.dev</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
        $docxFile = new UploadedFile($docxTmp, 'cv.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);

        $docUpload = $this->postJson("/api/sites/{$site->id}/assets", ['file' => $docxFile])->assertCreated();
        $docUpload->assertJsonPath('is_image', false);
        $docUpload->assertJsonPath('extracted_email', 'asha@portfolio.dev');
        $this->assertStringContainsString('Asha Verma', (string) $docUpload->json('extracted_text'));
        @unlink($docxTmp);

        // List assets endpoint
        $this->getJson("/api/sites/{$site->id}/assets")->assertOk()->assertJsonCount(2, 'assets');
    }
}
