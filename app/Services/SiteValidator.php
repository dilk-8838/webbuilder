<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;

class SiteValidator
{
    private const SAFE_PROTOCOLS = ['http', 'https', 'mailto', 'tel'];

    public static function sanitizeUrl(?string $raw, string $fallback = '#'): string
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            return $fallback;
        }
        if (str_starts_with($trimmed, '#') || (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//'))) {
            return $trimmed;
        }
        $scheme = parse_url($trimmed, PHP_URL_SCHEME);
        if (! is_string($scheme)) {
            return $fallback;
        }

        return in_array(strtolower($scheme), self::SAFE_PROTOCOLS, true) ? $trimmed : $fallback;
    }

    public static function sanitizeHex(?string $hex, string $fallback = '#1f513f'): string
    {
        $trimmed = trim((string) $hex);

        return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $trimmed) === 1
            ? strtolower($trimmed)
            : $fallback;
    }

    public static function slugify(string $value, string $fallback = 'my-site'): string
    {
        $slug = Str::of($value)->ascii()->slug()->limit(48, '')->trim('-')->toString();

        return $slug !== '' ? $slug : $fallback;
    }

    /**
     * Validates and normalizes an incoming SiteDocument array before persistence.
     *
     * @param  array<string, mixed>  $doc
     * @return array<string, mixed>
     */
    public static function normalizeDocument(array $doc): array
    {
        $siteName = mb_substr(trim((string) ($doc['siteName'] ?? 'Untitled Site')), 0, 80);
        if ($siteName === '') {
            $siteName = 'Untitled Site';
        }

        $rawCategory = $doc['category'] ?? 'saas';
        $category = in_array($rawCategory, ['saas', 'portfolio', 'local-business', 'event'], true)
            ? $rawCategory
            : 'saas';

        $themeInput = is_array($doc['theme'] ?? null) ? $doc['theme'] : [];
        $baseTheme = ThemePresets::getTokens((string) ($themeInput['presetId'] ?? 'atelier-paper'));
        $accent = self::sanitizeHex($themeInput['accent'] ?? null, $baseTheme['accent']);

        $fontPair = isset($themeInput['fontPair'], ThemePresets::fontPairs()[$themeInput['fontPair']])
            ? $themeInput['fontPair']
            : $baseTheme['fontPair'];
        $radius = isset($themeInput['radius'], ThemePresets::radii()[$themeInput['radius']])
            ? $themeInput['radius']
            : $baseTheme['radius'];

        $theme = [
            'presetId' => (string) ($themeInput['presetId'] ?? $baseTheme['presetId']),
            'bg' => self::sanitizeHex($themeInput['bg'] ?? null, $baseTheme['bg']),
            'surface' => self::sanitizeHex($themeInput['surface'] ?? null, $baseTheme['surface']),
            'surfaceAlt' => self::sanitizeHex($themeInput['surfaceAlt'] ?? null, $baseTheme['surfaceAlt']),
            'text' => self::sanitizeHex($themeInput['text'] ?? null, $baseTheme['text']),
            'muted' => self::sanitizeHex($themeInput['muted'] ?? null, $baseTheme['muted']),
            'border' => self::sanitizeHex($themeInput['border'] ?? null, $baseTheme['border']),
            'accent' => $accent,
            'accentText' => ThemePresets::contrastTextForHex($accent),
            'fontPair' => $fontPair,
            'radius' => $radius,
        ];

        $seoInput = is_array($doc['seo'] ?? null) ? $doc['seo'] : [];
        $seo = [
            'title' => mb_substr(trim((string) ($seoInput['title'] ?? $siteName)), 0, 80) ?: $siteName,
            'description' => mb_substr(trim((string) ($seoInput['description'] ?? '')), 0, 180),
        ];

        $pages = is_array($doc['pages'] ?? null) ? $doc['pages'] : [];
        $firstPage = is_array($pages[0] ?? null) ? $pages[0] : ['id' => 'home', 'path' => '/', 'title' => 'Home', 'sections' => []];
        $rawSections = is_array($firstPage['sections'] ?? null) ? array_slice($firstPage['sections'], 0, 20) : [];

        $allowedTypes = array_keys(SiteTemplates::sectionLabels());
        $sections = [];
        foreach ($rawSections as $sec) {
            if (! is_array($sec)) {
                continue;
            }
            $type = (string) ($sec['type'] ?? '');
            if (! in_array($type, $allowedTypes, true)) {
                continue;
            }
            $variants = SiteTemplates::sectionVariants()[$type] ?? ['simple'];
            $variant = in_array($sec['variant'] ?? '', $variants, true) ? $sec['variant'] : $variants[0];
            $rawId = trim((string) ($sec['id'] ?? ''));
            $id = preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $rawId) === 1
                ? $rawId
                : SiteTemplates::makeSectionId($type);
            $props = is_array($sec['props'] ?? null) ? $sec['props'] : [];

            $sections[] = [
                'id' => $id,
                'type' => $type,
                'variant' => $variant,
                'props' => self::sanitizeProps($type, $props),
            ];
        }

        if ($sections === []) {
            $sections[] = SiteTemplates::defaultSection('hero', $siteName);
        }

        return [
            'version' => 1,
            'siteName' => $siteName,
            'category' => $category,
            'seo' => $seo,
            'theme' => $theme,
            'pages' => [
                [
                    'id' => (string) ($firstPage['id'] ?? 'home'),
                    'path' => (string) ($firstPage['path'] ?? '/'),
                    'title' => (string) ($firstPage['title'] ?? 'Home'),
                    'sections' => $sections,
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $props
     * @return array<string, mixed>
     */
    private static function sanitizeProps(string $type, array $props): array
    {
        foreach (['ctaHref', 'primaryCtaHref', 'secondaryCtaHref', 'buttonHref'] as $key) {
            if (array_key_exists($key, $props)) {
                $props[$key] = self::sanitizeUrl((string) $props[$key]);
            }
        }
        if (array_key_exists('imageUrl', $props)) {
            $props['imageUrl'] = self::sanitizeUrl((string) $props['imageUrl'], '');
        }
        if ($type === 'navbar' || $type === 'footer') {
            $links = is_array($props['links'] ?? null) ? array_slice($props['links'], 0, 8) : [];
            $props['links'] = array_values(array_map(fn ($link) => [
                'label' => mb_substr(trim((string) ($link['label'] ?? 'Link')), 0, 60),
                'href' => self::sanitizeUrl((string) ($link['href'] ?? '#')),
            ], array_filter($links, 'is_array')));
        }
        if ($type === 'pricing' && is_array($props['tiers'] ?? null)) {
            $props['tiers'] = array_values(array_map(function ($tier) {
                $tier['ctaHref'] = self::sanitizeUrl((string) ($tier['ctaHref'] ?? '#contact'));
                $tier['highlighted'] = (bool) ($tier['highlighted'] ?? false);
                $tier['features'] = array_values(array_filter(array_map('strval', is_array($tier['features'] ?? null) ? $tier['features'] : [])));

                return $tier;
            }, array_filter(array_slice($props['tiers'], 0, 3), 'is_array')));
        }

        return $props;
    }
}
