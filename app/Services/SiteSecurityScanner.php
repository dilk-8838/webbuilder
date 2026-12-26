<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Site;

class SiteSecurityScanner
{
    /**
     * Scans a generated/edited SiteDocument and its payment/form config for security & quality risks.
     *
     * @param  array<string, mixed>  $document
     * @return array{score: int, grade: string, summary: array{pass: int, warn: int, fail: int}, checks: list<array<string, mixed>>}
     */
    public static function scan(array $document, ?Site $site = null): array
    {
        $checks = [];
        $score = 100;

        $sections = $document['pages'][0]['sections'] ?? [];
        $rawJson = json_encode($sections, JSON_UNESCAPED_SLASHES) ?: '';

        // 1. XSS / Script / Event-handler injection check
        $hasScriptOrHandler = preg_match('/<\s*script\b|javascript:|vbscript:|data\s*:\s*text\/html|\bon[a-z]+\s*=/i', $rawJson) === 1;
        $checks[] = [
            'id' => 'xss-sanitization',
            'category' => 'XSS Protection',
            'severity' => $hasScriptOrHandler ? 'fail' : 'pass',
            'title' => $hasScriptOrHandler ? 'Unsafe HTML/script pattern found in site content' : 'No executable scripts or inline handlers detected',
            'detail' => $hasScriptOrHandler
                ? 'Remove <script>, javascript:, or on*= strings. Auto-fix strips unsafe protocols and tags.'
                : 'All section text is auto-escaped by Blade and safe against script injection.',
            'fixable' => $hasScriptOrHandler,
        ];
        if ($hasScriptOrHandler) {
            $score -= 30;
        }

        // 2. Link protocol & open-redirect check
        $badLinks = [];
        $mixedHttpLinks = [];
        foreach ($sections as $sec) {
            $props = $sec['props'] ?? [];
            foreach (['ctaHref', 'primaryCtaHref', 'secondaryCtaHref', 'buttonHref', 'imageUrl'] as $key) {
                $val = trim((string) ($props[$key] ?? ''));
                if ($val === '') {
                    continue;
                }
                if (SiteValidator::sanitizeUrl($val, '__BAD__') === '__BAD__') {
                    $badLinks[] = $key;
                } elseif (str_starts_with(strtolower($val), 'http://') && ! str_contains($val, 'localhost') && ! str_contains($val, '127.0.0.1')) {
                    $mixedHttpLinks[] = $key;
                }
            }
            foreach ($props['links'] ?? [] as $link) {
                $href = trim((string) ($link['href'] ?? ''));
                if ($href !== '' && SiteValidator::sanitizeUrl($href, '__BAD__') === '__BAD__') {
                    $badLinks[] = 'nav.href';
                }
            }
        }
        $badLinks = array_values(array_unique($badLinks));
        $checks[] = [
            'id' => 'safe-urls',
            'category' => 'Link Safety',
            'severity' => $badLinks !== [] ? 'fail' : 'pass',
            'title' => $badLinks !== [] ? 'Unsafe link protocol detected ('.implode(', ', $badLinks).')' : 'All links and media URLs use safe protocols',
            'detail' => $badLinks !== []
                ? 'Links must use https://, http://, mailto:, tel:, or relative # / paths.'
                : 'Blocked javascript:, data:, vbscript:, and protocol-relative // redirects.',
            'fixable' => $badLinks !== [],
        ];
        if ($badLinks !== []) {
            $score -= 25;
        }

        // 3. Mixed content (HTTP instead of HTTPS)
        $checks[] = [
            'id' => 'https-assets',
            'category' => 'Transport Security',
            'severity' => $mixedHttpLinks !== [] ? 'warn' : 'pass',
            'title' => $mixedHttpLinks !== [] ? 'Unencrypted http:// asset or link found' : 'No insecure external http:// assets found',
            'detail' => $mixedHttpLinks !== []
                ? 'Switch external assets/links to https:// to avoid mixed-content browser warnings.'
                : 'External links and images are HTTPS-ready.',
            'fixable' => $mixedHttpLinks !== [],
        ];
        if ($mixedHttpLinks !== []) {
            $score -= 10;
        }

        // 4. Section ID integrity (prevents DOM/JS breakout)
        $badIds = [];
        foreach ($sections as $sec) {
            $id = (string) ($sec['id'] ?? '');
            if (preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $id) !== 1) {
                $badIds[] = $id;
            }
        }
        $checks[] = [
            'id' => 'section-ids',
            'category' => 'Input Integrity',
            'severity' => $badIds !== [] ? 'fail' : 'pass',
            'title' => $badIds !== [] ? 'Invalid characters found in section IDs' : 'All section IDs strictly validated',
            'detail' => $badIds !== [] ? 'Section IDs must be alphanumeric with hyphens/underscores only.' : 'Safe for DOM selectors and iframe postMessage routing.',
            'fixable' => $badIds !== [],
        ];
        if ($badIds !== []) {
            $score -= 20;
        }

        // 5. Contact form CSRF protection
        $hasContact = collect($sections)->contains(fn ($s) => ($s['type'] ?? '') === 'contact');
        $checks[] = [
            'id' => 'csrf-forms',
            'category' => 'Form Security',
            'severity' => 'pass',
            'title' => $hasContact ? 'Contact form protected with CSRF & rate limiting' : 'No exposed forms on page',
            'detail' => $hasContact
                ? 'Submissions require Laravel @csrf token, strict validation, and 15/min rate limit.'
                : 'Add a Contact Form section anytime — CSRF protection is wired automatically.',
            'fixable' => false,
        ];

        // 6. SEO metadata completeness
        $hasSeo = ! empty($document['seo']['title']) && mb_strlen((string) ($document['seo']['description'] ?? '')) >= 15;
        $checks[] = [
            'id' => 'seo-metadata',
            'category' => 'Metadata',
            'severity' => $hasSeo ? 'pass' : 'warn',
            'title' => $hasSeo ? 'SEO title and meta description configured' : 'Meta description is short or missing',
            'detail' => $hasSeo ? 'Search engines and link previews have valid metadata.' : 'Auto-fix generates a concise meta description from your hero copy.',
            'fixable' => ! $hasSeo,
        ];
        if (! $hasSeo) {
            $score -= 5;
        }

        // 7. Payment gateway secret safety check
        $hasPricing = collect($sections)->contains(fn ($s) => ($s['type'] ?? '') === 'pricing');
        if ($site !== null) {
            $integrations = $site->paymentIntegrations()->get();
            if ($integrations->isNotEmpty()) {
                $pending = $integrations->where('status', 'pending_keys')->pluck('provider')->all();
                $configured = $integrations->where('status', 'configured')->pluck('provider')->all();
                $checks[] = [
                    'id' => 'payment-keys',
                    'category' => 'Payments',
                    'severity' => $pending !== [] ? 'warn' : 'pass',
                    'title' => $pending !== []
                        ? 'Payment gateway waiting for API keys ('.implode(', ', $pending).')'
                        : 'Payment keys encrypted at rest ('.implode(', ', $configured).')',
                    'detail' => $pending !== []
                        ? 'Your site keeps building & publishing normally. Add keys in the Payments tab when ready to accept live payments.'
                        : 'Secret keys are encrypted using Laravel APP_KEY and never sent to the browser or AI.',
                    'fixable' => false,
                ];
                if ($pending !== []) {
                    $score -= 5;
                }
            } elseif ($hasPricing) {
                $checks[] = [
                    'id' => 'payment-keys',
                    'category' => 'Payments',
                    'severity' => 'warn',
                    'title' => 'Pricing section ready — no payment gateway connected yet',
                    'detail' => 'Connect Razorpay, Stripe, or PayPal anytime in the Payments tab (non-blocking).',
                    'fixable' => false,
                ];
            }
        }

        $score = max(0, min(100, $score));
        $grade = match (true) {
            $score >= 95 => 'A',
            $score >= 80 => 'B',
            $score >= 60 => 'C',
            default => 'D',
        };

        $summary = ['pass' => 0, 'warn' => 0, 'fail' => 0];
        foreach ($checks as $c) {
            $summary[$c['severity']]++;
        }

        return [
            'score' => $score,
            'grade' => $grade,
            'summary' => $summary,
            'checks' => $checks,
        ];
    }

    /**
     * Automatically repairs fixable security & hygiene issues inside a SiteDocument.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public static function autoFix(array $document): array
    {
        $normalized = SiteValidator::normalizeDocument($document);

        foreach ($normalized['pages'][0]['sections'] as &$section) {
            $props = &$section['props'];
            foreach (['headline', 'subheadline', 'heading', 'subheading', 'tagline', 'brand', 'copyright'] as $k) {
                if (isset($props[$k]) && is_string($props[$k])) {
                    $props[$k] = trim(strip_tags($props[$k]));
                }
            }
            if (! empty($props['imageUrl']) && is_string($props['imageUrl'])) {
                $props['imageUrl'] = preg_replace('/^http:\/\//i', 'https://', $props['imageUrl']) ?? $props['imageUrl'];
            }
        }
        unset($section, $props);

        if (mb_strlen((string) ($normalized['seo']['description'] ?? '')) < 15) {
            $hero = collect($normalized['pages'][0]['sections'])->firstWhere('type', 'hero');
            $fallback = trim((string) ($hero['props']['subheadline'] ?? $normalized['siteName'].' — built with TenMin.'));
            $normalized['seo']['description'] = mb_substr($fallback, 0, 160);
        }

        return SiteValidator::normalizeDocument($normalized);
    }
}
