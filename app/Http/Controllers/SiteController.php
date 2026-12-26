<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Models\PaymentIntegration;
use App\Models\Site;
use App\Models\SiteRevision;
use App\Services\AiClient;
use App\Services\DocumentExtractor;
use App\Services\HtmlExporter;
use App\Services\SiteGenerator;
use App\Services\SiteSecurityScanner;
use App\Services\SiteTemplates;
use App\Services\SiteValidator;
use App\Services\ThemePresets;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteController extends Controller
{
    public function dashboard(AiClient $ai): View
    {
        $userId = (int) auth()->id();
        $sites = Site::where('user_id', $userId)
            ->withCount(['formSubmissions', 'revisions', 'aiJobs'])
            ->latest('updated_at')
            ->get();
        $submissions = FormSubmission::whereHas('site', fn ($q) => $q->where('user_id', $userId))
            ->with('site:id,name')
            ->latest()
            ->limit(20)
            ->get();

        return view('dashboard', [
            'sites' => $sites,
            'submissions' => $submissions,
            'aiStatus' => $ai->publicStatus(),
        ]);
    }

    public function aiStatus(AiClient $ai): JsonResponse
    {
        return response()->json($ai->publicStatus());
    }

    public function apiIndex(): JsonResponse
    {
        $sites = Site::where('user_id', (int) auth()->id())
            ->withCount(['formSubmissions', 'revisions', 'aiJobs'])
            ->latest('updated_at')
            ->get();

        return response()->json(['sites' => $sites]);
    }

    public function apiShow(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        return response()->json([
            'site' => $site,
            'revisions' => $site->revisions()->latest('created_at')->limit(20)->get(),
            'submissions' => $site->formSubmissions()->limit(50)->get(),
            'assets' => $site->assets()->limit(50)->get(),
            'ai_jobs' => $site->aiJobs()->limit(20)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'category' => 'required|in:saas,portfolio,local-business,event',
        ]);

        $doc = SiteTemplates::build($data['category']);
        $site = $this->createSiteWithUniqueSlug($doc);

        if ($request->expectsJson()) {
            return response()->json(['site' => $site], 201);
        }

        return redirect()->route('sites.editor', $site);
    }

    public function generate(Request $request, SiteGenerator $generator): RedirectResponse|JsonResponse
    {
        @set_time_limit(120);

        $data = $request->validate([
            'category' => 'required|in:saas,portfolio,local-business,event',
            'business_name' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:500',
            'tone' => 'required|in:clear,warm,bold',
            'preset_id' => 'nullable|string|max:40',
            'attachments' => 'nullable|array|max:6',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,webp,gif,pdf,docx,txt,md,csv,json,html|max:8192',
        ]);

        $uploadedFiles = $request->file('attachments', []);
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = $uploadedFiles ? [$uploadedFiles] : [];
        }

        $docTexts = [];
        $extractedEmail = null;
        $suggestedName = null;
        $imageFiles = [];

        foreach ($uploadedFiles as $file) {
            if (DocumentExtractor::isImage($file)) {
                $imageFiles[] = $file;
            } else {
                $parsed = DocumentExtractor::extract($file);
                if ($parsed['text'] !== '') {
                    $docTexts[] = "=== File: {$file->getClientOriginalName()} ===\n{$parsed['text']}";
                }
                $extractedEmail ??= $parsed['email'];
                $suggestedName ??= $parsed['suggested_name'];
            }
        }

        $contextText = implode("\n\n", $docTexts);
        $businessName = trim((string) ($data['business_name'] ?? '')) ?: ($suggestedName ?? 'My Website');
        $description = trim((string) ($data['description'] ?? ''));
        if ($description === '' && $contextText !== '') {
            $firstSnippet = preg_replace('/^===.*?===\s*/m', '', $contextText);
            $description = mb_substr(trim((string) preg_replace('/\s+/', ' ', (string) $firstSnippet)), 0, 260);
        }
        if (mb_strlen($description) < 3) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Please enter a short description or upload a readable resume/file.'], 422);
            }

            return back()->withErrors(['description' => 'Please enter a short description or upload a readable resume/file.'])->withInput();
        }

        $brief = [
            'category' => $data['category'],
            'business_name' => $businessName,
            'description' => $description,
            'tone' => $data['tone'],
            'preset_id' => $data['preset_id'] ?? null,
            'context_text' => $contextText !== '' ? $contextText : null,
            'contact_email' => $extractedEmail,
            'hero_image_url' => null,
        ];

        // Create site shell first so uploaded images & AI job logs link directly to the site UUID.
        $initial = $generator->buildDeterministic($brief);
        $site = $this->createSiteWithUniqueSlug($initial);

        $firstImageUrl = null;
        foreach ($imageFiles as $img) {
            $ext = strtolower($img->getClientOriginalExtension() ?: 'png');
            $filename = Str::uuid()->toString().'.'.$ext;
            $path = $img->storeAs("sites/{$site->id}", $filename, 'public');
            $url = Storage::disk('public')->url($path);
            $site->assets()->create([
                'disk' => 'public',
                'path' => $path,
                'url' => $url,
                'original_name' => mb_substr($img->getClientOriginalName(), 0, 160),
                'mime_type' => (string) $img->getMimeType(),
                'size_bytes' => (int) $img->getSize(),
            ]);
            $firstImageUrl ??= $url;
        }

        if ($firstImageUrl !== null) {
            $brief['hero_image_url'] = $firstImageUrl;
        }

        $result = $generator->generate($brief, $site->id);
        $site->update([
            'name' => $result['document']['siteName'],
            'category' => $result['document']['category'],
            'draft_document' => $result['document'],
        ]);
        if ($result['source'] === 'ai' || $firstImageUrl !== null) {
            $site->revisions()->create([
                'document' => $result['document'],
                'is_published' => false,
                'created_at' => now(),
            ]);
        }

        // Auto-attach a non-blocking payment gateway stub if the brief asks for payments (never blocks build).
        $detectedProvider = $this->detectRequestedPaymentProvider($brief['description'].' '.($brief['context_text'] ?? ''));
        if ($detectedProvider !== null) {
            $site->paymentIntegrations()->firstOrCreate(
                ['provider' => $detectedProvider],
                [
                    'mode' => 'test',
                    'currency' => $detectedProvider === 'razorpay' ? 'INR' : 'USD',
                    'status' => 'pending_keys',
                ],
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'site' => $site->fresh(),
                'source' => $result['source'],
                'model' => $result['model'],
                'duration_ms' => $result['duration_ms'],
                'tokens_used' => $result['tokens_used'],
                'extracted_chars' => mb_strlen($contextText),
                'uploaded_images' => count($imageFiles),
                'payment_pending' => $detectedProvider,
                'security' => SiteSecurityScanner::scan($result['document'], $site),
                'editor_url' => route('sites.editor', $site),
            ], 201);
        }

        return redirect()->route('sites.editor', $site);
    }

    public function duplicate(Site $site): RedirectResponse|JsonResponse
    {
        $this->authorizeSite($site);
        $copyDoc = $site->draft_document;
        $copyDoc['siteName'] = mb_substr($site->name.' Copy', 0, 80);
        $copy = $this->createSiteWithUniqueSlug($copyDoc);

        if (request()->expectsJson()) {
            return response()->json(['site' => $copy], 201);
        }

        return redirect()->route('dashboard')->with('status', "Duplicated \"{$site->name}\".");
    }

    public function editor(Site $site, AiClient $ai): View
    {
        $this->authorizeSite($site);

        return view('editor', [
            'site' => $site,
            'aiStatus' => $ai->publicStatus(),
            'security' => SiteSecurityScanner::scan($site->draft_document, $site),
            'payments' => $site->paymentIntegrations()->get()->map(fn (PaymentIntegration $p) => $p->toSafeArray())->values()->all(),
            'revisions' => $site->revisions()->latest('created_at')->limit(15)->get(['id', 'is_published', 'created_at']),
            'presets' => ThemePresets::all(),
            'fontPairs' => ThemePresets::fontPairs(),
            'sectionLabels' => SiteTemplates::sectionLabels(),
            'sectionVariants' => SiteTemplates::sectionVariants(),
            'defaultSections' => collect(['hero', 'features', 'testimonials', 'pricing', 'faq', 'cta', 'contact'])
                ->mapWithKeys(fn (string $t) => [$t => SiteTemplates::defaultSection($t, $site->name)])
                ->all(),
        ]);
    }

    public function preview(Request $request, Site $site): Response
    {
        $this->authorizeSite($site);
        $doc = $request->isMethod('post') && is_array($request->input('document'))
            ? SiteValidator::normalizeDocument($request->input('document'))
            : $site->draft_document;

        $selectedId = $request->input('selected_section_id');

        $html = view('blocks.render-site', [
            'document' => $doc,
            'site' => $site,
            'editable' => true,
            'interactiveForms' => false,
            'selectedSectionId' => is_string($selectedId) ? $selectedId : null,
        ])->render();

        return response($html, 200)->header('Content-Type', 'text/html; charset=utf-8');
    }

    public function saveDraft(Request $request, Site $site): JsonResponse
    {
        $this->authorizeSite($site);
        $data = $request->validate([
            'document' => 'required|array',
            'slug' => 'nullable|string|max:80',
        ]);

        $normalized = SiteValidator::normalizeDocument($data['document']);
        $slug = ! empty($data['slug'])
            ? $this->uniqueSlug($data['slug'], $site->id)
            : $site->slug;

        $site->update([
            'name' => $normalized['siteName'],
            'category' => $normalized['category'],
            'slug' => $slug,
            'draft_document' => $normalized,
        ]);

        return response()->json([
            'slug' => $site->slug,
            'status' => $site->status,
            'updated_at' => $site->updated_at?->toISOString(),
        ]);
    }

    public function publish(Site $site): JsonResponse
    {
        $this->authorizeSite($site);
        $snapshot = SiteValidator::normalizeDocument($site->draft_document);
        $now = now();

        $site->update([
            'published_document' => $snapshot,
            'status' => 'published',
            'published_at' => $now,
        ]);

        $revision = $site->revisions()->create([
            'document' => $snapshot,
            'is_published' => true,
            'created_at' => $now,
        ]);

        return response()->json([
            'slug' => $site->slug,
            'status' => 'published',
            'revision_id' => $revision->id,
            'published_at' => $now->toISOString(),
            'live_url' => route('live.show', $site->slug),
            'live_path' => "/sites/{$site->slug}",
        ]);
    }

    public function revisions(Site $site): JsonResponse
    {
        $this->authorizeSite($site);
        $revisions = $site->revisions()
            ->latest('created_at')
            ->limit(25)
            ->get(['id', 'site_id', 'is_published', 'created_at']);

        return response()->json(['revisions' => $revisions]);
    }

    public function restoreRevision(Site $site, SiteRevision $revision): JsonResponse
    {
        $this->authorizeSite($site);
        abort_if($revision->site_id !== $site->id, 404);

        $doc = SiteValidator::normalizeDocument($revision->document);
        $site->update([
            'name' => $doc['siteName'],
            'draft_document' => $doc,
        ]);

        return response()->json([
            'document' => $doc,
            'restored_from' => $revision->id,
        ]);
    }

    public function aiEdit(Request $request, Site $site, SiteGenerator $generator): JsonResponse
    {
        $this->authorizeSite($site);
        @set_time_limit(120);

        $data = $request->validate([
            'instruction' => 'required|string|min:4|max:12000',
            'document' => 'nullable|array',
        ]);

        $baseDoc = is_array($data['document'] ?? null)
            ? SiteValidator::normalizeDocument($data['document'])
            : $site->draft_document;

        try {
            $result = $generator->applyPromptEdit($baseDoc, $data['instruction'], $site->id);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }

        $site->update([
            'name' => $result['document']['siteName'],
            'draft_document' => $result['document'],
        ]);

        $revision = $site->revisions()->create([
            'document' => $result['document'],
            'is_published' => false,
            'created_at' => now(),
        ]);

        // Also attach requested payment gateway without interrupting AI editing.
        $detectedProvider = $this->detectRequestedPaymentProvider($data['instruction']);
        $paymentPending = null;
        if ($detectedProvider !== null) {
            $integration = $site->paymentIntegrations()->firstOrCreate(
                ['provider' => $detectedProvider],
                [
                    'mode' => 'test',
                    'currency' => $detectedProvider === 'razorpay' ? 'INR' : 'USD',
                    'status' => 'pending_keys',
                ],
            );
            $paymentPending = $integration->status === 'pending_keys' ? $detectedProvider : null;
        }

        return response()->json([
            'document' => $result['document'],
            'source' => $result['source'],
            'model' => $result['model'],
            'duration_ms' => $result['duration_ms'],
            'revision_id' => $revision->id,
            'payment_pending' => $paymentPending,
            'security' => SiteSecurityScanner::scan($result['document'], $site),
        ]);
    }

    public function aiSection(Request $request, Site $site, SiteGenerator $generator): JsonResponse
    {
        $this->authorizeSite($site);
        @set_time_limit(90);

        $data = $request->validate([
            'type' => 'required|in:hero,features,testimonials,pricing,faq,contact,cta',
            'prompt' => 'required|string|min:4|max:300',
        ]);

        $result = $generator->generateSection($data['type'], $site->name, $data['prompt'], $site->id);

        return response()->json($result, 201);
    }

    public function rewrite(Request $request, Site $site, SiteGenerator $generator): JsonResponse
    {
        $this->authorizeSite($site);
        @set_time_limit(60);

        $data = $request->validate([
            'text' => 'required|string|max:600',
            'mode' => 'required|in:shorter,punchier,clearer,professional,friendly',
        ]);

        return response()->json($generator->rewriteCopy($data['text'], $data['mode'], $site->id));
    }

    public function assets(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        return response()->json([
            'assets' => $site->assets()->get(),
        ]);
    }

    public function securityReport(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        return response()->json(SiteSecurityScanner::scan($site->draft_document, $site));
    }

    public function securityFix(Site $site): JsonResponse
    {
        $this->authorizeSite($site);
        $fixed = SiteSecurityScanner::autoFix($site->draft_document);
        $site->update([
            'name' => $fixed['siteName'],
            'draft_document' => $fixed,
        ]);

        return response()->json([
            'document' => $fixed,
            'security' => SiteSecurityScanner::scan($fixed, $site),
        ]);
    }

    public function payments(Site $site): JsonResponse
    {
        $this->authorizeSite($site);

        return response()->json([
            'payments' => $site->paymentIntegrations()->get()->map(fn (PaymentIntegration $p) => $p->toSafeArray())->values(),
        ]);
    }

    public function savePayment(Request $request, Site $site): JsonResponse
    {
        $this->authorizeSite($site);
        $data = $request->validate([
            'provider' => 'required|in:razorpay,stripe,paypal',
            'mode' => 'nullable|in:test,live',
            'currency' => 'nullable|string|size:3',
            'public_key' => 'nullable|string|max:240',
            'secret_key' => 'nullable|string|max:240',
            'webhook_secret' => 'nullable|string|max:240',
        ]);

        $existing = $site->paymentIntegrations()->firstWhere('provider', $data['provider']);
        $publicKey = array_key_exists('public_key', $data) && trim((string) $data['public_key']) !== ''
            ? trim((string) $data['public_key'])
            : $existing?->public_key;
        $secretKey = array_key_exists('secret_key', $data) && trim((string) $data['secret_key']) !== ''
            ? trim((string) $data['secret_key'])
            : $existing?->secret_key;
        $webhookSecret = array_key_exists('webhook_secret', $data) && trim((string) $data['webhook_secret']) !== ''
            ? trim((string) $data['webhook_secret'])
            : $existing?->webhook_secret;

        $hasKeys = ! empty($publicKey) && ! empty($secretKey);
        $defaultCurrency = $data['provider'] === 'razorpay' ? 'INR' : 'USD';

        $integration = $site->paymentIntegrations()->updateOrCreate(
            ['provider' => $data['provider']],
            [
                'mode' => $data['mode'] ?? ($existing?->mode ?? 'test'),
                'currency' => strtoupper($data['currency'] ?? ($existing?->currency ?? $defaultCurrency)),
                'public_key' => $publicKey,
                'secret_key' => $secretKey,
                'webhook_secret' => $webhookSecret,
                'status' => $hasKeys ? 'configured' : 'pending_keys',
            ],
        );

        return response()->json([
            'payment' => $integration->toSafeArray(),
            'security' => SiteSecurityScanner::scan($site->draft_document, $site),
        ]);
    }

    public function deletePayment(Site $site, string $provider): JsonResponse
    {
        $this->authorizeSite($site);
        abort_unless(in_array($provider, ['razorpay', 'stripe', 'paypal'], true), 404);
        $site->paymentIntegrations()->where('provider', $provider)->delete();

        return response()->json([
            'ok' => true,
            'security' => SiteSecurityScanner::scan($site->draft_document, $site),
        ]);
    }

    public function uploadAsset(Request $request, Site $site): JsonResponse
    {
        $this->authorizeSite($site);
        $data = $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,gif,pdf,docx,txt,md,csv,json,html|max:8192',
        ]);

        $file = $data['file'];
        // Reject disguised double-extension uploads such as "shell.php.png".
        if (preg_match('/\.(php|phtml|phar|exe|sh|bat|js|svg)\./i', $file->getClientOriginalName()) === 1) {
            return response()->json(['error' => 'Unsafe filename rejected.'], 422);
        }
        $isImage = DocumentExtractor::isImage($file);
        $extracted = $isImage ? null : DocumentExtractor::extract($file);
        $ext = strtolower($file->getClientOriginalExtension() ?: ($isImage ? 'png' : 'txt'));
        $filename = Str::uuid()->toString().'.'.$ext;
        $path = $file->storeAs("sites/{$site->id}", $filename, 'public');
        $url = Storage::disk('public')->url($path);

        $asset = $site->assets()->create([
            'disk' => 'public',
            'path' => $path,
            'url' => $url,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 160),
            'mime_type' => (string) $file->getMimeType(),
            'size_bytes' => (int) $file->getSize(),
        ]);

        return response()->json([
            'asset' => $asset,
            'is_image' => $isImage,
            'extracted_text' => $extracted['text'] ?? null,
            'extracted_email' => $extracted['email'] ?? null,
            'suggested_name' => $extracted['suggested_name'] ?? null,
        ], 201);
    }

    public function export(Site $site): Response
    {
        $this->authorizeSite($site);
        $html = HtmlExporter::render($site->draft_document);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$site->slug.'.html"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Site $site): RedirectResponse|JsonResponse
    {
        $this->authorizeSite($site);
        // Strict UUID check guarantees derived storage deletion stays confined to one site folder.
        if (Str::isUuid($site->id)) {
            Storage::disk('public')->deleteDirectory("sites/{$site->id}");
        }
        $site->delete();

        if (request()->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('dashboard')->with('status', 'Site deleted.');
    }

    /** @param array<string, mixed> $doc */
    private function createSiteWithUniqueSlug(array $doc): Site
    {
        $normalized = SiteValidator::normalizeDocument($doc);
        $slug = $this->uniqueSlug($normalized['siteName']);

        $site = Site::create([
            'user_id' => auth()->id(),
            'name' => $normalized['siteName'],
            'slug' => $slug,
            'category' => $normalized['category'],
            'status' => 'draft',
            'draft_document' => $normalized,
        ]);

        $site->revisions()->create([
            'document' => $normalized,
            'is_published' => false,
            'created_at' => now(),
        ]);

        return $site;
    }

    private function authorizeSite(Site $site): void
    {
        abort_unless(
            auth()->check() && $site->user_id !== null && (int) $site->user_id === (int) auth()->id(),
            403,
            'You do not have access to this website.',
        );
    }

    private function detectRequestedPaymentProvider(string $text): ?string
    {
        $lower = mb_strtolower($text);
        if (str_contains($lower, 'razorpay')) {
            return 'razorpay';
        }
        if (str_contains($lower, 'stripe')) {
            return 'stripe';
        }
        if (str_contains($lower, 'paypal')) {
            return 'paypal';
        }
        if (preg_match('/\b(payment gateway|checkout|accept payments|buy now|sell online)\b/', $lower) === 1) {
            return 'razorpay';
        }

        return null;
    }

    private function uniqueSlug(string $baseName, ?string $ignoreId = null): string
    {
        $base = SiteValidator::slugify($baseName, 'site');
        $query = Site::query()->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));
        if (! (clone $query)->where('slug', $base)->exists()) {
            return $base;
        }
        for ($i = 2; $i < 999; $i++) {
            $candidate = "{$base}-{$i}";
            if (! (clone $query)->where('slug', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $base.'-'.substr(md5((string) microtime(true)), 0, 5);
    }
}
