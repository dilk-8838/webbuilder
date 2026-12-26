<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AiJob;

class SiteGenerator
{
    public function __construct(private readonly ?AiClient $ai = null) {}

    private function client(): AiClient
    {
        return $this->ai ?? app(AiClient::class);
    }

    /**
     * Generates a complete tailored SiteDocument using a fast compact JSON patch (~2–4s on NVIDIA).
     *
     * @param  array{category?: string, business_name: string, description: string, tone?: string, preset_id?: string|null, context_text?: string|null, contact_email?: string|null, hero_image_url?: string|null}  $brief
     * @return array{document: array<string, mixed>, source: string, model: string, duration_ms: int, tokens_used: int|null}
     */
    public function generate(array $brief, ?string $siteId = null): array
    {
        $base = $this->buildDeterministic($brief);
        $client = $this->client();
        $started = hrtime(true);

        if ($client->isConfigured()) {
            $contextText = trim((string) ($brief['context_text'] ?? ''));
            $system = 'Return ONLY a compact valid JSON object (no markdown fences) with these optional keys: '
                .'brand, headline, subheadline, primaryCtaLabel, secondaryCtaLabel, featuresHeading, featuresSubheading, '
                .'features (array of 3 {title,description}), faq (array of 3 {question,answer}), '
                .'contactHeading, contactSubheading, contactEmail, contactLocation, ctaHeading, ctaSubheading, '
                .'seoTitle, seoDescription, themePreset (atelier-paper|nordic-slate|terracotta-studio|obsidian-draft|ink-brutal), accent (hex). '
                .'Use REAL details from the brief and any attached resume. Never use lorem ipsum.';

            $user = sprintf(
                "Name: %s\nCategory: %s\nTone: %s\nBrief: %s%s",
                $brief['business_name'],
                $base['category'],
                $brief['tone'] ?? 'clear',
                $brief['description'],
                $contextText !== '' ? "\n\nAttached Resume/File:\n".mb_substr($contextText, 0, 5000) : '',
            );

            try {
                $resp = $client->complete($system, $user, 0.45, 900);
                $decoded = AiClient::extractJsonObject($resp['text']);
                if (is_array($decoded)) {
                    $merged = $this->applyPatchToDocument($base, $decoded, $brief['hero_image_url'] ?? null);
                    $this->logJob($siteId, 'generate', $resp['provider'], $resp['model'], $brief['description'], 'completed', $resp['duration_ms'], $resp['tokens']);

                    return [
                        'document' => $merged,
                        'source' => 'ai',
                        'model' => $resp['model'],
                        'duration_ms' => $resp['duration_ms'],
                        'tokens_used' => $resp['tokens'],
                    ];
                }
                $lastError = 'Model returned invalid JSON patch.';
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }

            $durationMs = (int) round((hrtime(true) - $started) / 1_000_000);
            $this->logJob($siteId, 'generate', $client->provider(), $client->model(), $brief['description'], 'fallback', $durationMs, null, $lastError);
        }

        return [
            'document' => $base,
            'source' => 'local-template',
            'model' => 'deterministic-template',
            'duration_ms' => (int) round((hrtime(true) - $started) / 1_000_000),
            'tokens_used' => null,
        ];
    }

    /**
     * Vibe-coding whole-site prompt edit via compact JSON patch (~2–4s instead of regenerating entire JSON).
     *
     * @param  array<string, mixed>  $currentDoc
     * @return array{document: array<string, mixed>, source: string, model: string, duration_ms: int}
     */
    public function applyPromptEdit(array $currentDoc, string $instruction, ?string $siteId = null): array
    {
        $client = $this->client();
        $started = hrtime(true);

        if (! $client->isConfigured()) {
            throw new \RuntimeException('Configure AI_PROVIDER and AI_API_KEY in .env to use AI prompt editing.');
        }

        $summary = $this->summarizeDocument($currentDoc);
        $system = 'Apply the user instruction to the current website summary and return ONLY a compact JSON patch object (no markdown) '
            .'containing ONLY the keys that should change. Allowed keys: brand, headline, subheadline, primaryCtaLabel, secondaryCtaLabel, '
            .'heroVariant (split|centered|minimal), featuresHeading, featuresSubheading, features (array of up to 4 {title,description}), '
            .'testimonials (array of up to 2 {quote,author,role}), faq (array of up to 4 {question,answer}), '
            .'ctaHeading, ctaSubheading, ctaButtonLabel, contactHeading, contactSubheading, contactEmail, contactLocation, '
            .'seoTitle, seoDescription, themePreset (atelier-paper|nordic-slate|terracotta-studio|obsidian-draft|ink-brutal), '
            .'accent (hex), fontPair (editorial|modern|geometric|humanist), radius (none|soft|rounded).';

        $user = "Instruction: {$instruction}\n\nCurrent Site Summary:\n".json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        try {
            $resp = $client->complete($system, $user, 0.4, 900);
            $decoded = AiClient::extractJsonObject($resp['text']);
            if (is_array($decoded)) {
                $merged = $this->applyPatchToDocument($currentDoc, $decoded);
                $this->logJob($siteId, 'prompt-edit', $resp['provider'], $resp['model'], $instruction, 'completed', $resp['duration_ms'], $resp['tokens']);

                return [
                    'document' => $merged,
                    'source' => 'ai',
                    'model' => $resp['model'],
                    'duration_ms' => $resp['duration_ms'],
                ];
            }
            throw new \RuntimeException('Model returned invalid JSON patch.');
        } catch (\Throwable $e) {
            $durationMs = (int) round((hrtime(true) - $started) / 1_000_000);
            $this->logJob($siteId, 'prompt-edit', $client->provider(), $client->model(), $instruction, 'failed', $durationMs, null, $e->getMessage());
            throw new \RuntimeException('AI edit failed: '.$e->getMessage());
        }
    }

    /**
     * Generates a single tailored section JSON object for a site.
     *
     * @return array{section: array<string, mixed>, source: string, model: string}
     */
    public function generateSection(string $type, string $brand, string $prompt, ?string $siteId = null): array
    {
        $template = SiteTemplates::defaultSection($type, $brand);
        $client = $this->client();

        if ($client->isConfigured()) {
            $system = 'Generate a single website section JSON object matching the exact keys, id prefix, type, and variant options of the template. '
                .'Include at most 3 concise items. Return ONLY raw valid JSON.';
            $user = "Brand: {$brand}\nSection Type: {$type}\nPrompt: {$prompt}\n\nTemplate:\n".json_encode($template);

            try {
                $resp = $client->complete($system, $user, 0.5, 900);
                $decoded = AiClient::extractJsonObject($resp['text']);
                if (is_array($decoded) && ($decoded['type'] ?? '') === $type && is_array($decoded['props'] ?? null)) {
                    $wrapped = SiteValidator::normalizeDocument([
                        'siteName' => $brand,
                        'pages' => [['id' => 'home', 'path' => '/', 'title' => 'Home', 'sections' => [$decoded]]],
                    ]);
                    $this->logJob($siteId, 'section', $resp['provider'], $resp['model'], $prompt, 'completed', $resp['duration_ms'], $resp['tokens']);

                    return [
                        'section' => $wrapped['pages'][0]['sections'][0],
                        'source' => 'ai',
                        'model' => $resp['model'],
                    ];
                }
            } catch (\Throwable $e) {
                $this->logJob($siteId, 'section', $client->provider(), $client->model(), $prompt, 'fallback', 0, null, $e->getMessage());
            }
        }

        return [
            'section' => $template,
            'source' => 'local-template',
            'model' => 'deterministic-template',
        ];
    }

    /**
     * Inline copy rewrite via NVIDIA AI with deterministic fallback.
     *
     * @return array{text: string, source: string, model: string}
     */
    public function rewriteCopy(string $text, string $mode, ?string $siteId = null): array
    {
        $client = $this->client();

        if ($client->isConfigured()) {
            $system = "Rewrite the user's website copy to be {$mode}. Keep the same meaning, plain language, zero quotes, zero markdown. Return ONLY the rewritten text.";

            try {
                $resp = $client->complete($system, $text, 0.5, 220);
                $rewritten = trim(trim($resp['text']), "\"'");
                if ($rewritten !== '') {
                    $this->logJob($siteId, 'rewrite', $resp['provider'], $resp['model'], "{$mode}: {$text}", 'completed', $resp['duration_ms'], $resp['tokens']);

                    return [
                        'text' => $rewritten,
                        'source' => 'ai',
                        'model' => $resp['model'],
                    ];
                }
            } catch (\Throwable $e) {
                $this->logJob($siteId, 'rewrite', $client->provider(), $client->model(), "{$mode}: {$text}", 'fallback', 0, null, $e->getMessage());
            }
        }

        return [
            'text' => CopyRewriter::rewrite($text, $mode),
            'source' => 'local-fallback',
            'model' => 'deterministic',
        ];
    }

    /**
     * @param  array{category?: string, business_name: string, description: string, tone?: string, preset_id?: string|null, context_text?: string|null, contact_email?: string|null, hero_image_url?: string|null}  $brief
     * @return array<string, mixed>
     */
    public function buildDeterministic(array $brief): array
    {
        $category = $this->inferCategory(
            (string) ($brief['category'] ?? 'saas'),
            $brief['business_name'].' '.$brief['description'].' '.mb_substr((string) ($brief['context_text'] ?? ''), 0, 600),
        );
        $template = SiteTemplates::build($category);
        $presetId = ! empty($brief['preset_id']) ? (string) $brief['preset_id'] : (string) $template['theme']['presetId'];
        $theme = ThemePresets::getTokens($presetId);
        $name = trim($brief['business_name']);
        $desc = trim((string) preg_replace('/\s+/', ' ', $brief['description']));
        $firstSentence = trim(preg_split('/[.!?]/', $desc)[0] ?: $desc);
        $slug = SiteValidator::slugify($name, 'site');
        $tone = (string) ($brief['tone'] ?? 'clear');
        $heroImage = trim((string) ($brief['hero_image_url'] ?? ''));
        $contactEmail = trim((string) ($brief['contact_email'] ?? '')) ?: "hello@{$slug}.com";
        $contextLines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($brief['context_text'] ?? '')) ?: [])));

        $headline = match ($tone) {
            'bold' => "{$name}: {$firstSentence}.",
            'warm' => "Welcome to {$name} — ".mb_strtolower($firstSentence).'.',
            default => "{$name} helps you move forward clearly.",
        };
        if (mb_strlen($headline) > 135) {
            $headline = rtrim(mb_substr($headline, 0, 132)).'...';
        }

        $sections = [];
        foreach ($template['pages'][0]['sections'] as $section) {
            $type = $section['type'];
            if ($type === 'navbar') {
                $section['props']['brand'] = $name;
            } elseif ($type === 'hero') {
                $section['props']['headline'] = $headline;
                $section['props']['subheadline'] = $desc;
                $section['props']['imageAlt'] = "{$name} preview";
                if ($heroImage !== '') {
                    $section['props']['imageUrl'] = $heroImage;
                    $section['variant'] = 'split';
                }
            } elseif ($type === 'features' && count($contextLines) >= 3) {
                $extractedItems = [];
                foreach (array_slice($contextLines, 1, 3) as $line) {
                    $extractedItems[] = [
                        'title' => mb_substr($line, 0, 64),
                        'description' => 'Imported directly from your uploaded document.',
                    ];
                }
                if ($extractedItems !== []) {
                    $section['props']['items'] = $extractedItems;
                }
            } elseif ($type === 'contact') {
                $section['props']['email'] = $contactEmail;
            } elseif ($type === 'footer') {
                $section['props']['brand'] = $name;
                $section['props']['tagline'] = mb_substr($firstSentence, 0, 120);
                $section['props']['copyright'] = '© '.date('Y')." {$name}. All rights reserved.";
            }
            $sections[] = $section;
        }

        $template['siteName'] = $name;
        $template['category'] = $category;
        $template['seo'] = [
            'title' => "{$name} — ".mb_substr($firstSentence, 0, 52),
            'description' => mb_substr($desc, 0, 160),
        ];
        $template['theme'] = $theme;
        $template['pages'][0]['sections'] = $sections;

        return SiteValidator::normalizeDocument($template);
    }

    /**
     * Merges either a compact AI patch OR a full SiteDocument into the existing document safely.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $patch
     * @return array<string, mixed>
     */
    private function applyPatchToDocument(array $base, array $patch, ?string $forceHeroImage = null): array
    {
        // Support full SiteDocument responses too (e.g. OpenAI/Gemini or tests).
        if (! empty($patch['pages'][0]['sections']) && is_array($patch['pages'][0]['sections'])) {
            $doc = $patch;
        } else {
            $doc = $base;
            if (! empty($patch['brand']) && is_string($patch['brand'])) {
                $doc['siteName'] = trim($patch['brand']);
            }
            if (! empty($patch['themePreset']) && is_string($patch['themePreset'])) {
                $doc['theme'] = ThemePresets::getTokens($patch['themePreset']);
            }
            if (! empty($patch['accent']) && is_string($patch['accent'])) {
                $doc['theme']['accent'] = SiteValidator::sanitizeHex($patch['accent'], $doc['theme']['accent']);
            }
            if (! empty($patch['fontPair']) && is_string($patch['fontPair'])) {
                $doc['theme']['fontPair'] = $patch['fontPair'];
            }
            if (! empty($patch['radius']) && is_string($patch['radius'])) {
                $doc['theme']['radius'] = $patch['radius'];
            }
            if (! empty($patch['seoTitle']) && is_string($patch['seoTitle'])) {
                $doc['seo']['title'] = $patch['seoTitle'];
            }
            if (! empty($patch['seoDescription']) && is_string($patch['seoDescription'])) {
                $doc['seo']['description'] = $patch['seoDescription'];
            }

            foreach ($doc['pages'][0]['sections'] as &$section) {
                $type = $section['type'] ?? '';
                if ($type === 'navbar' && ! empty($patch['brand'])) {
                    $section['props']['brand'] = $doc['siteName'];
                } elseif ($type === 'hero') {
                    foreach (['headline', 'subheadline', 'primaryCtaLabel', 'secondaryCtaLabel'] as $k) {
                        if (isset($patch[$k]) && is_string($patch[$k]) && trim($patch[$k]) !== '') {
                            $section['props'][$k] = trim($patch[$k]);
                        }
                    }
                    if (! empty($patch['heroVariant']) && is_string($patch['heroVariant'])) {
                        $section['variant'] = $patch['heroVariant'];
                    }
                } elseif ($type === 'features') {
                    if (! empty($patch['featuresHeading']) && is_string($patch['featuresHeading'])) {
                        $section['props']['heading'] = $patch['featuresHeading'];
                    }
                    if (! empty($patch['featuresSubheading']) && is_string($patch['featuresSubheading'])) {
                        $section['props']['subheading'] = $patch['featuresSubheading'];
                    }
                    if (! empty($patch['features']) && is_array($patch['features'])) {
                        $items = array_values(array_filter($patch['features'], fn ($i) => is_array($i) && ! empty($i['title'])));
                        if ($items !== []) {
                            $section['props']['items'] = array_map(fn ($i) => [
                                'title' => (string) $i['title'],
                                'description' => (string) ($i['description'] ?? ''),
                            ], array_slice($items, 0, 6));
                        }
                    }
                } elseif ($type === 'testimonials' && ! empty($patch['testimonials']) && is_array($patch['testimonials'])) {
                    $items = array_values(array_filter($patch['testimonials'], fn ($i) => is_array($i) && ! empty($i['quote'])));
                    if ($items !== []) {
                        $section['props']['items'] = array_map(fn ($i) => [
                            'quote' => (string) $i['quote'],
                            'author' => (string) ($i['author'] ?? 'Client'),
                            'role' => (string) ($i['role'] ?? ''),
                        ], array_slice($items, 0, 4));
                    }
                } elseif ($type === 'faq' && ! empty($patch['faq']) && is_array($patch['faq'])) {
                    $items = array_values(array_filter($patch['faq'], fn ($i) => is_array($i) && ! empty($i['question'])));
                    if ($items !== []) {
                        $section['props']['items'] = array_map(fn ($i) => [
                            'question' => (string) $i['question'],
                            'answer' => (string) ($i['answer'] ?? ''),
                        ], array_slice($items, 0, 6));
                    }
                } elseif ($type === 'cta') {
                    if (! empty($patch['ctaHeading'])) {
                        $section['props']['heading'] = (string) $patch['ctaHeading'];
                    }
                    if (! empty($patch['ctaSubheading'])) {
                        $section['props']['subheading'] = (string) $patch['ctaSubheading'];
                    }
                    if (! empty($patch['ctaButtonLabel'])) {
                        $section['props']['buttonLabel'] = (string) $patch['ctaButtonLabel'];
                    }
                } elseif ($type === 'contact') {
                    if (! empty($patch['contactHeading'])) {
                        $section['props']['heading'] = (string) $patch['contactHeading'];
                    }
                    if (! empty($patch['contactSubheading'])) {
                        $section['props']['subheading'] = (string) $patch['contactSubheading'];
                    }
                    if (! empty($patch['contactEmail'])) {
                        $section['props']['email'] = (string) $patch['contactEmail'];
                    }
                    if (! empty($patch['contactLocation'])) {
                        $section['props']['location'] = (string) $patch['contactLocation'];
                    }
                } elseif ($type === 'footer' && ! empty($patch['brand'])) {
                    $section['props']['brand'] = $doc['siteName'];
                    $section['props']['copyright'] = '© '.date('Y')." {$doc['siteName']}. All rights reserved.";
                }
            }
            unset($section);
        }

        if (! empty($forceHeroImage)) {
            foreach ($doc['pages'][0]['sections'] as &$sec) {
                if (($sec['type'] ?? '') === 'hero') {
                    $sec['props']['imageUrl'] = $forceHeroImage;
                    $sec['variant'] = 'split';
                }
            }
            unset($sec);
        }

        return SiteValidator::normalizeDocument($doc);
    }

    /**
     * @param  array<string, mixed>  $doc
     * @return array<string, mixed>
     */
    private function summarizeDocument(array $doc): array
    {
        $summary = [
            'brand' => $doc['siteName'] ?? '',
            'category' => $doc['category'] ?? 'saas',
            'themePreset' => $doc['theme']['presetId'] ?? 'atelier-paper',
            'accent' => $doc['theme']['accent'] ?? '#1f513f',
        ];
        foreach ($doc['pages'][0]['sections'] ?? [] as $s) {
            if (($s['type'] ?? '') === 'hero') {
                $summary['headline'] = $s['props']['headline'] ?? '';
                $summary['subheadline'] = $s['props']['subheadline'] ?? '';
            } elseif (($s['type'] ?? '') === 'features') {
                $summary['featuresHeading'] = $s['props']['heading'] ?? '';
                $summary['features'] = array_slice($s['props']['items'] ?? [], 0, 3);
            } elseif (($s['type'] ?? '') === 'contact') {
                $summary['contactEmail'] = $s['props']['email'] ?? '';
            }
        }

        return $summary;
    }

    private function inferCategory(string $selected, string $text): string
    {
        if ($selected !== 'saas') {
            return $selected;
        }
        $lower = mb_strtolower($text);
        if (preg_match('/\b(portfolio|resume|cv|personal site|developer|designer|freelance)\b/', $lower) === 1) {
            return 'portfolio';
        }
        if (preg_match('/\b(bakery|cafe|coffee|restaurant|clinic|salon|gym|plumber|dentist|studio)\b/', $lower) === 1) {
            return 'local-business';
        }
        if (preg_match('/\b(event|workshop|meetup|conference|summit|webinar|hackathon|launch day)\b/', $lower) === 1) {
            return 'event';
        }

        return $selected;
    }

    private function logJob(
        ?string $siteId,
        string $kind,
        string $provider,
        string $model,
        string $prompt,
        string $status,
        int $durationMs,
        ?int $tokensUsed = null,
        ?string $errorMessage = null,
    ): void {
        if ($siteId === null) {
            return;
        }
        try {
            AiJob::create([
                'site_id' => $siteId,
                'kind' => $kind,
                'provider' => $provider,
                'model' => $model,
                'prompt' => mb_substr($prompt, 0, 500),
                'status' => $status,
                'duration_ms' => max(0, $durationMs),
                'tokens_used' => $tokensUsed,
                'error_message' => $errorMessage ? mb_substr($errorMessage, 0, 400) : null,
            ]);
        } catch (\Throwable) {
            // Never break user flow if telemetry logging fails.
        }
    }
}
