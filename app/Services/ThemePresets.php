<?php

declare(strict_types=1);

namespace App\Services;

class ThemePresets
{
    /** @return array<string, array{label: string, heading: string, body: string}> */
    public static function fontPairs(): array
    {
        return [
            'editorial' => [
                'label' => 'Editorial Serif',
                'heading' => 'Georgia, "Times New Roman", Cambria, serif',
                'body' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
            ],
            'modern' => [
                'label' => 'Clean Grotesk',
                'heading' => '"Segoe UI", Inter, system-ui, -apple-system, sans-serif',
                'body' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
            ],
            'geometric' => [
                'label' => 'Crisp Studio',
                'heading' => '"Trebuchet MS", "Segoe UI", system-ui, sans-serif',
                'body' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
            ],
            'humanist' => [
                'label' => 'Warm Sans',
                'heading' => 'Verdana, "Segoe UI", system-ui, sans-serif',
                'body' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
            ],
        ];
    }

    /** @return array<string, array{card: string, button: string, badge: string}> */
    public static function radii(): array
    {
        return [
            'none' => ['card' => '0px', 'button' => '0px', 'badge' => '0px'],
            'soft' => ['card' => '10px', 'button' => '8px', 'badge' => '6px'],
            'rounded' => ['card' => '20px', 'button' => '9999px', 'badge' => '9999px'],
        ];
    }

    /** @return list<array{id: string, name: string, description: string, tokens: array<string, string>}> */
    public static function all(): array
    {
        return [
            [
                'id' => 'atelier-paper',
                'name' => 'Atelier Paper',
                'description' => 'Warm paper ground, deep charcoal ink, forest accent.',
                'tokens' => [
                    'presetId' => 'atelier-paper',
                    'bg' => '#faf8f4',
                    'surface' => '#ffffff',
                    'surfaceAlt' => '#f1ede4',
                    'text' => '#1a1917',
                    'muted' => '#57534e',
                    'border' => '#e2ddd2',
                    'accent' => '#1f513f',
                    'accentText' => '#faf8f4',
                    'fontPair' => 'editorial',
                    'radius' => 'soft',
                ],
            ],
            [
                'id' => 'nordic-slate',
                'name' => 'Nordic Slate',
                'description' => 'Crisp cool white, slate ink, clear cobalt action.',
                'tokens' => [
                    'presetId' => 'nordic-slate',
                    'bg' => '#ffffff',
                    'surface' => '#f8fafc',
                    'surfaceAlt' => '#eef2f6',
                    'text' => '#0f172a',
                    'muted' => '#475569',
                    'border' => '#dce3ec',
                    'accent' => '#1d4ed8',
                    'accentText' => '#ffffff',
                    'fontPair' => 'modern',
                    'radius' => 'soft',
                ],
            ],
            [
                'id' => 'terracotta-studio',
                'name' => 'Terracotta',
                'description' => 'Sun-baked alabaster with espresso type and clay accent.',
                'tokens' => [
                    'presetId' => 'terracotta-studio',
                    'bg' => '#fcf7f2',
                    'surface' => '#ffffff',
                    'surfaceAlt' => '#f5ebe0',
                    'text' => '#241914',
                    'muted' => '#655147',
                    'border' => '#e5d5c5',
                    'accent' => '#b44c2e',
                    'accentText' => '#ffffff',
                    'fontPair' => 'editorial',
                    'radius' => 'rounded',
                ],
            ],
            [
                'id' => 'obsidian-draft',
                'name' => 'Obsidian Draft',
                'description' => 'Architectural dark canvas with chalk type and amber CTA.',
                'tokens' => [
                    'presetId' => 'obsidian-draft',
                    'bg' => '#111214',
                    'surface' => '#1a1c20',
                    'surfaceAlt' => '#23262c',
                    'text' => '#f4f3ef',
                    'muted' => '#a6a9b0',
                    'border' => '#2e323a',
                    'accent' => '#e29b38',
                    'accentText' => '#111214',
                    'fontPair' => 'geometric',
                    'radius' => 'soft',
                ],
            ],
            [
                'id' => 'ink-brutal',
                'name' => 'Ink Press',
                'description' => 'High-contrast monochrome print feel with sharp edges.',
                'tokens' => [
                    'presetId' => 'ink-brutal',
                    'bg' => '#ffffff',
                    'surface' => '#f6f6f4',
                    'surfaceAlt' => '#ecece8',
                    'text' => '#111111',
                    'muted' => '#4d4d48',
                    'border' => '#1d1d1b',
                    'accent' => '#111111',
                    'accentText' => '#ffffff',
                    'fontPair' => 'modern',
                    'radius' => 'none',
                ],
            ],
        ];
    }

    /** @return array<string, string> */
    public static function getTokens(string $presetId): array
    {
        foreach (self::all() as $preset) {
            if ($preset['id'] === $presetId) {
                return $preset['tokens'];
            }
        }

        return self::all()[0]['tokens'];
    }

    public static function contrastTextForHex(string $hex): string
    {
        $clean = ltrim(trim($hex), '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }
        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            return '#ffffff';
        }
        $r = hexdec(substr($clean, 0, 2));
        $g = hexdec(substr($clean, 2, 2));
        $b = hexdec(substr($clean, 4, 2));
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        return $luminance > 0.6 ? '#111111' : '#ffffff';
    }

    /** @param array<string, string> $theme */
    public static function inlineCssVars(array $theme): string
    {
        $fonts = self::fontPairs()[$theme['fontPair'] ?? 'modern'] ?? self::fontPairs()['modern'];
        $radii = self::radii()[$theme['radius'] ?? 'soft'] ?? self::radii()['soft'];

        return sprintf(
            '--wb-bg:%s;--wb-surface:%s;--wb-surface-alt:%s;--wb-text:%s;--wb-muted:%s;--wb-border:%s;--wb-accent:%s;--wb-accent-text:%s;--wb-font-heading:%s;--wb-font-body:%s;--wb-radius-card:%s;--wb-radius-button:%s;--wb-radius-badge:%s;',
            $theme['bg'] ?? '#faf8f4',
            $theme['surface'] ?? '#ffffff',
            $theme['surfaceAlt'] ?? '#f1ede4',
            $theme['text'] ?? '#1a1917',
            $theme['muted'] ?? '#57534e',
            $theme['border'] ?? '#e2ddd2',
            $theme['accent'] ?? '#1f513f',
            $theme['accentText'] ?? '#faf8f4',
            $fonts['heading'],
            $fonts['body'],
            $radii['card'],
            $radii['button'],
            $radii['badge'],
        );
    }
}
