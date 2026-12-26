<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PaymentIntegration;
use App\Models\Site;
use App\Models\User;
use App\Services\SiteSecurityScanner;
use App\Services\SiteValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentsAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_security_headers_are_set_on_responses(): void
    {
        $res = $this->get('/')->assertOk();
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'DENY');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_preview_allows_sameorigin_framing_and_escapes_section_ids(): void
    {
        $site = Site::create([
            'user_id' => $this->user->id,
            'name' => 'SafeSite',
            'slug' => 'safe-site',
            'category' => 'saas',
            'status' => 'draft',
            'draft_document' => SiteValidator::normalizeDocument([
                'siteName' => 'SafeSite',
                'pages' => [[
                    'id' => 'home',
                    'path' => '/',
                    'title' => 'Home',
                    'sections' => [[
                        'id' => "evil');alert(1);//",
                        'type' => 'hero',
                        'variant' => 'split',
                        'props' => ['headline' => 'Hi', 'subheadline' => 'Safe'],
                    ]],
                ]],
            ]),
        ]);

        $res = $this->get("/preview/{$site->id}")->assertOk();
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringNotContainsString("alert(1)", $res->getContent());
        $this->assertStringContainsString('this.dataset.sectionId', $res->getContent());
    }

    public function test_double_extension_upload_is_rejected(): void
    {
        $site = Site::create([
            'user_id' => $this->user->id,
            'name' => 'UploadTest',
            'slug' => 'upload-test',
            'category' => 'saas',
            'status' => 'draft',
            'draft_document' => (new \App\Services\SiteGenerator)->buildDeterministic([
                'business_name' => 'UploadTest',
                'description' => 'Testing upload security.',
            ]),
        ]);

        $this->postJson("/api/sites/{$site->id}/assets", [
            'file' => UploadedFile::fake()->image('shell.php.png', 100, 100),
        ])->assertStatus(422);
    }

    public function test_non_blocking_razorpay_flow_and_encrypted_keys_and_checkout(): void
    {
        // Generate site requesting Razorpay — should NOT block even without keys!
        $gen = $this->postJson('/sites/generate', [
            'category' => 'saas',
            'business_name' => 'CourseHub',
            'description' => 'Online coding courses with Razorpay payments.',
            'tone' => 'clear',
        ])->assertCreated()->assertJsonPath('payment_pending', 'razorpay');

        $site = Site::findOrFail($gen->json('site.id'));
        $this->assertDatabaseHas('payment_integrations', [
            'site_id' => $site->id,
            'provider' => 'razorpay',
            'status' => 'pending_keys',
        ]);

        // Publish still works while keys are pending!
        $this->postJson("/api/sites/{$site->id}/publish")->assertOk();

        // Checkout returns clean 202 pending_keys message instead of crashing
        $this->postJson("/live/{$site->slug}/checkout", [
            'provider' => 'razorpay',
            'tier_name' => 'Starter',
        ])->assertStatus(202)->assertJsonPath('status', 'pending_keys');

        // Save real/test Razorpay keys — encrypted at rest and NEVER returned in response!
        $save = $this->postJson("/api/sites/{$site->id}/payments", [
            'provider' => 'razorpay',
            'mode' => 'test',
            'currency' => 'INR',
            'public_key' => 'rzp_test_ABC123XYZ',
            'secret_key' => 'super_secret_rzp_value',
        ])->assertOk()->assertJsonPath('payment.status', 'configured');

        $this->assertStringNotContainsString('super_secret_rzp_value', $save->getContent());
        $this->assertStringNotContainsString('rzp_test_ABC123XYZ', $save->getContent());

        // Confirm DB ciphertext does not contain plaintext secret
        $rawRow = \DB::table('payment_integrations')->where('site_id', $site->id)->first();
        $this->assertStringNotContainsString('super_secret_rzp_value', (string) $rawRow->secret_key);
        $this->assertSame('super_secret_rzp_value', PaymentIntegration::firstOrFail()->secret_key);

        // Live Razorpay order creation derives amount strictly from server-side published tier
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_Test123'], 200),
        ]);

        $this->postJson("/live/{$site->slug}/checkout", [
            'provider' => 'razorpay',
            'tier_name' => 'Starter',
        ])->assertOk()->assertJsonPath('status', 'ready')->assertJsonPath('order_id', 'order_Test123');
    }

    public function test_security_scanner_detects_and_autofixes_issues(): void
    {
        $badDoc = [
            'version' => 1,
            'siteName' => 'Test',
            'category' => 'saas',
            'seo' => ['title' => 'Test', 'description' => ''],
            'theme' => ['presetId' => 'nordic-slate'],
            'pages' => [[
                'id' => 'home',
                'path' => '/',
                'title' => 'Home',
                'sections' => [[
                    'id' => "bad'id",
                    'type' => 'hero',
                    'variant' => 'split',
                    'props' => [
                        'headline' => '<script>alert(1)</script>Hello',
                        'subheadline' => 'A helpful subheadline for users.',
                        'primaryCtaHref' => 'javascript:alert(1)',
                        'imageUrl' => 'http://example.com/photo.jpg',
                    ],
                ]],
            ]],
        ];

        $scanBefore = SiteSecurityScanner::scan($badDoc);
        $this->assertLessThan(60, $scanBefore['score']);
        $this->assertGreaterThan(0, $scanBefore['summary']['fail']);

        $fixed = SiteSecurityScanner::autoFix($badDoc);
        $scanAfter = SiteSecurityScanner::scan($fixed);
        $this->assertSame(100, $scanAfter['score']);
        $this->assertSame('A', $scanAfter['grade']);
        $this->assertSame(0, $scanAfter['summary']['fail']);
    }
}
