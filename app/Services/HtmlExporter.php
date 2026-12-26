<?php

declare(strict_types=1);

namespace App\Services;

class HtmlExporter
{
    /** @param array<string, mixed> $doc */
    public static function render(array $doc): string
    {
        $theme = $doc['theme'] ?? ThemePresets::getTokens('atelier-paper');
        $fonts = ThemePresets::fontPairs()[$theme['fontPair'] ?? 'modern'] ?? ThemePresets::fontPairs()['modern'];
        $radii = ThemePresets::radii()[$theme['radius'] ?? 'soft'] ?? ThemePresets::radii()['soft'];
        $seoTitle = e((string) ($doc['seo']['title'] ?? $doc['siteName'] ?? 'Website'));
        $seoDesc = e((string) ($doc['seo']['description'] ?? ''));

        $sectionsHtml = '';
        foreach ($doc['pages'][0]['sections'] ?? [] as $section) {
            $sectionsHtml .= self::renderSection($section)."\n";
        }

        return <<<HTML
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{$seoTitle}</title>
  <meta name="description" content="{$seoDesc}" />
  <style>
    :root {
      --bg: {$theme['bg']}; --surface: {$theme['surface']}; --alt: {$theme['surfaceAlt']};
      --text: {$theme['text']}; --muted: {$theme['muted']}; --border: {$theme['border']};
      --accent: {$theme['accent']}; --accent-text: {$theme['accentText']};
      --font-h: {$fonts['heading']}; --font-b: {$fonts['body']};
      --r-card: {$radii['card']}; --r-btn: {$radii['button']};
    }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--bg); color: var(--text); font-family: var(--font-b); line-height: 1.6; }
    a { color: inherit; text-decoration: none; }
    h1, h2, h3 { font-family: var(--font-h); line-height: 1.15; margin: 0 0 12px; }
    h1 { font-size: clamp(2.1rem, 5vw, 3.6rem); }
    h2 { font-size: clamp(1.7rem, 3vw, 2.3rem); }
    .container { max-width: 1100px; margin: 0 auto; padding: 0 24px; }
    .narrow { max-width: 740px; }
    .section { padding: 72px 0; }
    .hero { padding: 92px 0; }
    .alt { background: var(--alt); }
    .border-top { border-top: 1px solid var(--border); }
    .nav { position: sticky; top: 0; background: var(--bg); border-bottom: 1px solid var(--border); }
    .nav-inner { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 24px; flex-wrap: wrap; }
    .nav nav { display: flex; gap: 20px; color: var(--muted); font-size: 14px; }
    .brand { font-family: var(--font-h); font-weight: 700; font-size: 18px; }
    .lead { font-size: 1.125rem; color: var(--muted); margin: 16px 0 28px; }
    .muted { color: var(--muted); }
    .small { font-size: 12px; }
    .actions { display: flex; gap: 12px; flex-wrap: wrap; }
    .btn { display: inline-block; background: var(--accent); color: var(--accent-text); padding: 10px 20px; border-radius: var(--r-btn); font-weight: 600; font-size: 14px; }
    .btn-outline { display: inline-block; border: 1px solid var(--border); background: var(--surface); color: var(--text); padding: 10px 20px; border-radius: var(--r-btn); font-weight: 500; font-size: 14px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-top: 32px; }
    .grid.two { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
    .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--r-card); padding: 24px; }
    .card.highlight { border: 2px solid var(--accent); }
    .price { font-size: 2rem; font-weight: 700; margin: 10px 0; }
    .faq-item { border-bottom: 1px solid var(--border); padding: 16px 0; }
    .faq-item summary { font-weight: 600; cursor: pointer; }
    .cta-row { display: flex; justify-content: space-between; align-items: center; gap: 24px; flex-wrap: wrap; }
    .footer { padding: 36px 0; }
    .footer-inner { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
    .footer-links { display: flex; gap: 16px; font-size: 14px; color: var(--muted); }
    blockquote { margin: 0 0 12px; }
    figcaption { font-size: 14px; color: var(--muted); }
    ul { padding-left: 18px; color: var(--muted); font-size: 14px; }
  </style>
</head>
<body>
{$sectionsHtml}
</body>
</html>
HTML;
    }

    /** @param array<string, mixed> $section */
    private static function renderSection(array $section): string
    {
        $p = $section['props'] ?? [];

        return match ($section['type'] ?? '') {
            'navbar' => self::navbar($p),
            'hero' => self::hero($p),
            'features' => self::features($p),
            'testimonials' => self::testimonials($p),
            'pricing' => self::pricing($p),
            'faq' => self::faq($p),
            'contact' => self::contact($p),
            'cta' => self::cta($p),
            'footer' => self::footer($p),
            default => '',
        };
    }

    /** @param array<string, mixed> $p */
    private static function navbar(array $p): string
    {
        $links = '';
        foreach ($p['links'] ?? [] as $l) {
            $links .= '<a href="'.e(SiteValidator::sanitizeUrl($l['href'] ?? '#')).'">'.e((string) ($l['label'] ?? '')).'</a>';
        }
        $cta = ! empty($p['ctaLabel'])
            ? '<a class="btn" href="'.e(SiteValidator::sanitizeUrl($p['ctaHref'] ?? '#contact')).'">'.e((string) $p['ctaLabel']).'</a>'
            : '';

        return '<header class="nav"><div class="container nav-inner"><a class="brand" href="#">'.e((string) ($p['brand'] ?? '')).'</a><nav>'.$links.'</nav>'.$cta.'</div></header>';
    }

    /** @param array<string, mixed> $p */
    private static function hero(array $p): string
    {
        $primary = ! empty($p['primaryCtaLabel'])
            ? '<a class="btn" href="'.e(SiteValidator::sanitizeUrl($p['primaryCtaHref'] ?? '#')).'">'.e((string) $p['primaryCtaLabel']).'</a>'
            : '';
        $secondary = ! empty($p['secondaryCtaLabel'])
            ? '<a class="btn-outline" href="'.e(SiteValidator::sanitizeUrl($p['secondaryCtaHref'] ?? '#')).'">'.e((string) $p['secondaryCtaLabel']).'</a>'
            : '';

        return '<section class="section hero"><div class="container narrow"><h1>'.e((string) ($p['headline'] ?? '')).'</h1><p class="lead">'.e((string) ($p['subheadline'] ?? '')).'</p><div class="actions">'.$primary.$secondary.'</div></div></section>';
    }

    /** @param array<string, mixed> $p */
    private static function features(array $p): string
    {
        $cards = '';
        foreach ($p['items'] ?? [] as $item) {
            $cards .= '<article class="card"><h3>'.e((string) ($item['title'] ?? '')).'</h3><p class="muted">'.e((string) ($item['description'] ?? '')).'</p></article>';
        }
        $sub = ! empty($p['subheading']) ? '<p class="muted">'.e((string) $p['subheading']).'</p>' : '';

        return '<section id="features" class="section border-top"><div class="container"><h2>'.e((string) ($p['heading'] ?? '')).'</h2>'.$sub.'<div class="grid">'.$cards.'</div></div></section>';
    }

    /** @param array<string, mixed> $p */
    private static function testimonials(array $p): string
    {
        $cards = '';
        foreach ($p['items'] ?? [] as $item) {
            $role = ! empty($item['role']) ? ' · '.e((string) $item['role']) : '';
            $cards .= '<figure class="card"><blockquote>“'.e((string) ($item['quote'] ?? '')).'”</blockquote><figcaption>'.e((string) ($item['author'] ?? '')).$role.'</figcaption></figure>';
        }

        return '<section id="testimonials" class="section alt border-top"><div class="container"><h2>'.e((string) ($p['heading'] ?? '')).'</h2><div class="grid two">'.$cards.'</div></div></section>';
    }

    /** @param array<string, mixed> $p */
    private static function pricing(array $p): string
    {
        $tiers = '';
        foreach ($p['tiers'] ?? [] as $tier) {
            $hl = ! empty($tier['highlighted']);
            $feats = '';
            foreach ($tier['features'] ?? [] as $f) {
                $feats .= '<li>'.e((string) $f).'</li>';
            }
            $btnClass = $hl ? 'btn' : 'btn-outline';
            $cardClass = $hl ? 'card highlight' : 'card';
            $tiers .= '<div class="'.$cardClass.'"><h3>'.e((string) ($tier['name'] ?? '')).'</h3><div class="price">'.e((string) ($tier['price'] ?? '')).'</div><p class="muted">'.e((string) ($tier['description'] ?? '')).'</p><ul>'.$feats.'</ul><a class="'.$btnClass.'" href="'.e(SiteValidator::sanitizeUrl($tier['ctaHref'] ?? '#contact')).'">'.e((string) ($tier['ctaLabel'] ?? 'Choose')).'</a></div>';
        }
        $sub = ! empty($p['subheading']) ? '<p class="muted">'.e((string) $p['subheading']).'</p>' : '';

        return '<section id="pricing" class="section border-top"><div class="container"><h2>'.e((string) ($p['heading'] ?? '')).'</h2>'.$sub.'<div class="grid">'.$tiers.'</div></div></section>';
    }

    /** @param array<string, mixed> $p */
    private static function faq(array $p): string
    {
        $items = '';
        foreach ($p['items'] ?? [] as $item) {
            $items .= '<details class="faq-item"><summary>'.e((string) ($item['question'] ?? '')).'</summary><p class="muted">'.e((string) ($item['answer'] ?? '')).'</p></details>';
        }

        return '<section id="faq" class="section border-top"><div class="container narrow"><h2>'.e((string) ($p['heading'] ?? '')).'</h2>'.$items.'</div></section>';
    }

    /** @param array<string, mixed> $p */
    private static function contact(array $p): string
    {
        $sub = ! empty($p['subheading']) ? '<p class="muted">'.e((string) $p['subheading']).'</p>' : '';
        $email = ! empty($p['email'])
            ? '<p><a class="btn" href="'.e(SiteValidator::sanitizeUrl('mailto:'.$p['email'])).'">'.e((string) $p['email']).'</a></p>'
            : '';
        $loc = ! empty($p['location']) ? '<p class="muted">'.e((string) $p['location']).'</p>' : '';

        return '<section id="contact" class="section alt border-top"><div class="container narrow"><h2>'.e((string) ($p['heading'] ?? '')).'</h2>'.$sub.$email.$loc.'</div></section>';
    }

    /** @param array<string, mixed> $p */
    private static function cta(array $p): string
    {
        $sub = ! empty($p['subheading']) ? '<p class="muted">'.e((string) $p['subheading']).'</p>' : '';

        return '<section id="cta" class="section border-top"><div class="container cta-row"><div><h2>'.e((string) ($p['heading'] ?? '')).'</h2>'.$sub.'</div><a class="btn" href="'.e(SiteValidator::sanitizeUrl($p['buttonHref'] ?? '#contact')).'">'.e((string) ($p['buttonLabel'] ?? 'Start')).'</a></div></section>';
    }

    /** @param array<string, mixed> $p */
    private static function footer(array $p): string
    {
        $links = '';
        foreach ($p['links'] ?? [] as $l) {
            $links .= '<a href="'.e(SiteValidator::sanitizeUrl($l['href'] ?? '#')).'">'.e((string) ($l['label'] ?? '')).'</a>';
        }

        return '<footer class="footer border-top"><div class="container footer-inner"><strong>'.e((string) ($p['brand'] ?? '')).'</strong><div class="footer-links">'.$links.'</div><span class="muted small">'.e((string) ($p['copyright'] ?? '')).'</span></div></footer>';
    }
}
