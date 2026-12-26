<?php

declare(strict_types=1);

namespace App\Sdlc;

use App\Models\Project;
use App\Services\AiClient;
use App\Services\SiteValidator;

class BrandGenerator
{
    /** @var list<array{bg: string, surface: string, text: string, muted: string, accent: string, label: string}> */
    private const PALETTES = [
        ['label' => 'Slate Sky', 'bg' => '#0b1120', 'surface' => '#111827', 'text' => '#f8fafc', 'muted' => '#94a3b8', 'accent' => '#38bdf8'],
        ['label' => 'Forest Paper', 'bg' => '#0f1714', 'surface' => '#17231e', 'text' => '#f3f7f4', 'muted' => '#9eb0a5', 'accent' => '#34d399'],
        ['label' => 'Graphite Amber', 'bg' => '#121214', 'surface' => '#1c1c21', 'text' => '#f4f3ef', 'muted' => '#a1a1aa', 'accent' => '#f59e0b'],
        ['label' => 'Indigo Studio', 'bg' => '#0d0d1f', 'surface' => '#171733', 'text' => '#f5f3ff', 'muted' => '#a5b4fc', 'accent' => '#a78bfa'],
        ['label' => 'Stone Editorial', 'bg' => '#faf8f4', 'surface' => '#ffffff', 'text' => '#171614', 'muted' => '#57534e', 'accent' => '#0284c7'],
        ['label' => 'Warm Sand', 'bg' => '#171311', 'surface' => '#241e1b', 'text' => '#fdf6ee', 'muted' => '#c7b8a8', 'accent' => '#fb7185'],
    ];

    /** @var list<array{id: string, heading: string, body: string}> */
    private const FONT_PAIRS = [
        ['id' => 'geometric', 'heading' => 'Inter, Segoe UI, system-ui, sans-serif', 'body' => 'Inter, Segoe UI, system-ui, sans-serif'],
        ['id' => 'editorial', 'heading' => 'Georgia, Cambria, serif', 'body' => 'system-ui, -apple-system, sans-serif'],
        ['id' => 'technical', 'heading' => 'ui-sans-serif, system-ui, sans-serif', 'body' => 'ui-sans-serif, system-ui, sans-serif'],
    ];

    public function __construct(
        private readonly AiClient $ai,
        private readonly WorkspaceManager $workspace,
    ) {}

    /**
     * Generates a complete coherent brand identity for the given project,
     * preserving user-supplied name whenever provided.
     *
     * @return array{brand: array<string, mixed>, svg: string, tokens: int}
     */
    public function generate(Project $project): array
    {
        $seed = crc32($project->id.'|'.$project->name.'|'.$project->project_type);
        $palette = self::PALETTES[abs($seed) % count(self::PALETTES)];
        $fonts = self::FONT_PAIRS[abs($seed >> 3) % count(self::FONT_PAIRS)];

        $brand = [
            'name' => $project->name,
            'tagline' => $this->defaultTagline($project),
            'personality' => $this->inferPersonality($project),
            'audience' => $this->inferAudience($project),
            'palette' => [
                'bg' => $palette['bg'],
                'surface' => $palette['surface'],
                'text' => $palette['text'],
                'muted' => $palette['muted'],
                'accent' => $palette['accent'],
            ],
            'palette_label' => $palette['label'],
            'typography' => $fonts,
            'logo_style' => ['hexagon', 'diamond', 'stacked', 'aperture'][abs($seed >> 5) % 4],
            'source' => 'deterministic',
        ];

        $tokens = 0;
        if ($this->ai->isConfigured()) {
            try {
                $resp = $this->ai->complete(
                    SpecialistRegistry::get('ui_ux_designer')['system_prompt'],
                    "Create a cohesive brand identity for: {$project->name} ({$project->project_type}) — {$project->prompt}. "
                    .'Do NOT invent addresses, phone numbers, testimonials, prices, or legal claims. '
                    .'Return raw JSON: {"tagline":"max 8 words","personality":"2-3 words","audience":"short phrase","palette":{"bg":"#hex","surface":"#hex","text":"#hex","muted":"#hex","accent":"#hex"}}',
                    0.55,
                    320,
                );
                $tokens = (int) ($resp['tokens'] ?? 0);
                $parsed = AiClient::extractJsonObject($resp['text']);
                if (is_array($parsed)) {
                    if (! empty($parsed['tagline']) && is_string($parsed['tagline'])) {
                        $brand['tagline'] = mb_substr(trim(strip_tags($parsed['tagline'])), 0, 90);
                    }
                    if (! empty($parsed['personality']) && is_string($parsed['personality'])) {
                        $brand['personality'] = mb_substr(trim(strip_tags($parsed['personality'])), 0, 60);
                    }
                    if (! empty($parsed['audience']) && is_string($parsed['audience'])) {
                        $brand['audience'] = mb_substr(trim(strip_tags($parsed['audience'])), 0, 120);
                    }
                    if (is_array($parsed['palette'] ?? null)) {
                        foreach (['bg', 'surface', 'text', 'muted', 'accent'] as $key) {
                            if (! empty($parsed['palette'][$key])) {
                                $brand['palette'][$key] = SiteValidator::sanitizeHex((string) $parsed['palette'][$key], $brand['palette'][$key]);
                            }
                        }
                    }
                    $brand['source'] = 'ai';
                }
            } catch (\Throwable) {
                // Keep coherent deterministic identity safely.
            }
        }

        $svg = $this->buildLogoSvg($brand['name'], $brand['palette'], $brand['logo_style']);
        $this->persistBrandFiles($project, $brand, $svg);

        return ['brand' => $brand, 'svg' => $svg, 'tokens' => $tokens];
    }

    /**
     * Regenerates a single branding element without rebuilding the whole project.
     *
     * @param  string  $element  name|tagline|logo|palette|typography
     * @return array{brand: array<string, mixed>, svg: string, element: string, tokens: int}
     */
    public function regenerateElement(Project $project, string $element): array
    {
        $raw = $this->workspace->readFile($project, 'docs/branding/brand.json');
        $brand = $raw ? (json_decode($raw, true) ?: []) : [];
        if ($brand === []) {
            $gen = $this->generate($project);
            $brand = $gen['brand'];
        }

        $tokens = 0;
        $salt = random_int(1, 999999);

        switch ($element) {
            case 'name':
                $prefixes = ['North', 'Bright', 'Clear', 'Harbor', 'Vertex', 'Signal', 'Craft', 'Frame'];
                $suffixes = ['Lab', 'Studio', 'Works', 'Grid', 'Core', 'Forge', 'Line', 'Desk'];
                $brand['name'] = $prefixes[$salt % count($prefixes)].' '.$suffixes[($salt >> 3) % count($suffixes)];
                if ($this->ai->isConfigured()) {
                    try {
                        $resp = $this->ai->complete(
                            SpecialistRegistry::get('ui_ux_designer')['system_prompt'],
                            "Propose ONE short, original, memorable brand name (1-2 words, no explanation) for: {$project->prompt}. Avoid the name {$brand['name']}.",
                            0.8,
                            40,
                        );
                        $tokens = (int) ($resp['tokens'] ?? 0);
                        $candidate = trim(preg_replace('/["\'.`*#]/', '', strip_tags($resp['text'])) ?? '');
                        if ($candidate !== '' && mb_strlen($candidate) <= 40) {
                            $brand['name'] = $candidate;
                        }
                    } catch (\Throwable) {
                        // Keep deterministic suggestion.
                    }
                }
                break;

            case 'tagline':
                $options = [
                    'Built with clarity and speed.',
                    'Simple tools. Serious results.',
                    'Designed to earn attention.',
                    'From first idea to live launch.',
                    'Crafted for modern teams.',
                ];
                $brand['tagline'] = $options[$salt % count($options)];
                if ($this->ai->isConfigured()) {
                    try {
                        $resp = $this->ai->complete(
                            SpecialistRegistry::get('ui_ux_designer')['system_prompt'],
                            "Write ONE crisp tagline (max 8 words, no quotes, no hype) for {$brand['name']}: {$project->prompt}.",
                            0.75,
                            50,
                        );
                        $tokens = (int) ($resp['tokens'] ?? 0);
                        $candidate = trim(str_replace(['"', "'", '`'], '', strip_tags($resp['text'])));
                        if ($candidate !== '' && mb_strlen($candidate) <= 90) {
                            $brand['tagline'] = $candidate;
                        }
                    } catch (\Throwable) {
                        // Keep deterministic option.
                    }
                }
                break;

            case 'palette':
                $currentAccent = $brand['palette']['accent'] ?? '';
                $candidates = array_values(array_filter(self::PALETTES, fn ($p) => $p['accent'] !== $currentAccent));
                $pick = $candidates[$salt % count($candidates)];
                $brand['palette'] = [
                    'bg' => $pick['bg'],
                    'surface' => $pick['surface'],
                    'text' => $pick['text'],
                    'muted' => $pick['muted'],
                    'accent' => $pick['accent'],
                ];
                $brand['palette_label'] = $pick['label'];
                break;

            case 'typography':
                $currentId = $brand['typography']['id'] ?? '';
                $candidates = array_values(array_filter(self::FONT_PAIRS, fn ($f) => $f['id'] !== $currentId));
                $brand['typography'] = $candidates[$salt % count($candidates)];
                break;

            case 'logo':
            default:
                $styles = ['hexagon', 'diamond', 'stacked', 'aperture'];
                $current = $brand['logo_style'] ?? 'hexagon';
                $candidates = array_values(array_filter($styles, fn ($s) => $s !== $current));
                $brand['logo_style'] = $candidates[$salt % count($candidates)];
                break;
        }

        $svg = $this->buildLogoSvg($brand['name'] ?? $project->name, $brand['palette'] ?? self::PALETTES[0], $brand['logo_style'] ?? 'hexagon');
        $this->persistBrandFiles($project, $brand, $svg);

        return ['brand' => $brand, 'svg' => $svg, 'element' => $element, 'tokens' => $tokens];
    }

    /**
     * Generates a clean, original geometric SVG logo without robot clipart or unsafe scripts.
     *
     * @param  array{bg?: string, surface?: string, text?: string, muted?: string, accent?: string}  $palette
     */
    public function buildLogoSvg(string $name, array $palette, string $style = 'hexagon'): string
    {
        $bg = SiteValidator::sanitizeHex((string) ($palette['bg'] ?? '#0b1120'), '#0b1120');
        $accent = SiteValidator::sanitizeHex((string) ($palette['accent'] ?? '#38bdf8'), '#38bdf8');
        $text = SiteValidator::sanitizeHex((string) ($palette['text'] ?? '#f8fafc'), '#f8fafc');
        $label = htmlspecialchars(mb_substr($name, 0, 40).' logo', ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $mark = match ($style) {
            'diamond' => "<polygon points=\"32,12 52,32 32,52 12,32\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"3\" stroke-linejoin=\"round\"/><polygon points=\"32,22 42,32 32,42 22,32\" fill=\"{$accent}\"/>",
            'stacked' => "<rect x=\"14\" y=\"16\" width=\"36\" height=\"8\" rx=\"4\" fill=\"{$accent}\"/><rect x=\"14\" y=\"28\" width=\"26\" height=\"8\" rx=\"4\" fill=\"{$text}\" opacity=\"0.85\"/><rect x=\"14\" y=\"40\" width=\"16\" height=\"8\" rx=\"4\" fill=\"{$accent}\" opacity=\"0.65\"/>",
            'aperture' => "<rect x=\"14\" y=\"14\" width=\"36\" height=\"36\" rx=\"10\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"3\"/><line x1=\"18\" y1=\"46\" x2=\"46\" y2=\"18\" stroke=\"{$text}\" stroke-width=\"3\" stroke-linecap=\"round\"/>",
            default => "<polygon points=\"32,12 50,22 50,42 32,52 14,42 14,22\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"2.8\" stroke-linejoin=\"round\"/><polyline points=\"14,22 32,32 50,22\" fill=\"none\" stroke=\"{$accent}\" stroke-width=\"2.2\"/><line x1=\"32\" y1=\"32\" x2=\"32\" y2=\"52\" stroke=\"{$text}\" stroke-width=\"2.2\" opacity=\"0.85\"/>",
        };

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 64 64\" width=\"64\" height=\"64\" role=\"img\" aria-label=\"{$label}\">\n"
            ."  <rect x=\"2\" y=\"2\" width=\"60\" height=\"60\" rx=\"14\" fill=\"{$bg}\" stroke=\"{$accent}\" stroke-opacity=\"0.35\" stroke-width=\"1.5\"/>\n"
            ."  {$mark}\n"
            ."</svg>\n";
    }

    /** @param array<string, mixed> $brand */
    private function persistBrandFiles(Project $project, array $brand, string $svg): void
    {
        $pal = $brand['palette'];
        $guidelines = "# Brand Guidelines — {$brand['name']}\n\n"
            ."- **Tagline:** {$brand['tagline']}\n"
            ."- **Personality:** {$brand['personality']}\n"
            ."- **Target Audience:** {$brand['audience']}\n"
            ."- **Logo Style:** `{$brand['logo_style']}` (`public/assets/branding/logo.svg`)\n\n"
            ."## Color Palette\n"
            ."| Token | Hex |\n| --- | --- |\n"
            ."| Background | `{$pal['bg']}` |\n"
            ."| Surface | `{$pal['surface']}` |\n"
            ."| Primary Text | `{$pal['text']}` |\n"
            ."| Muted Text | `{$pal['muted']}` |\n"
            ."| Accent | `{$pal['accent']}` |\n\n"
            ."## Typography\n"
            ."- **Heading:** `{$brand['typography']['heading']}`\n"
            ."- **Body:** `{$brand['typography']['body']}`\n";

        $this->workspace->writeFile($project, 'docs/branding/brand.json', json_encode($brand, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), 'docs', 'scaffold');
        $this->workspace->writeFile($project, 'docs/branding/guidelines.md', $guidelines, 'docs', 'scaffold');
        $this->workspace->writeFile($project, 'public/assets/branding/logo.svg', $svg, 'assets', 'scaffold');
        $this->workspace->writeFile($project, 'public/favicon.svg', $svg, 'assets', 'scaffold');
    }

    private function defaultTagline(Project $project): string
    {
        return match ($project->project_type) {
            'portfolio' => 'Selected work, crafted with intent.',
            'ecommerce', 'marketplace' => 'Quality goods, straightforward checkout.',
            'saas' => 'Focused software for everyday teams.',
            'blog' => 'Clear notes and practical writing.',
            'booking' => 'Simple scheduling without the back-and-forth.',
            default => 'Built clearly for your audience.',
        };
    }

    private function inferPersonality(Project $project): string
    {
        return match ($project->project_type) {
            'portfolio' => 'Minimal, crafted',
            'saas', 'dashboard' => 'Clear, reliable',
            'ecommerce', 'marketplace' => 'Warm, trustworthy',
            default => 'Direct, modern',
        };
    }

    private function inferAudience(Project $project): string
    {
        return match ($project->project_type) {
            'portfolio' => 'Hiring teams and prospective clients',
            'saas', 'dashboard' => 'Operators and small teams',
            'ecommerce', 'marketplace' => 'Online shoppers seeking clear details',
            default => 'Visitors exploring '.$project->name,
        };
    }
}
