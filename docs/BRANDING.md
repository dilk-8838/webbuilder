# Brand Guidelines & Design Tokens

## Brand Identity

- **Name:** TenMin
- **Logo Mark:** *Architectural Keystone* — geometric hexagon cube plane with a rising spine representing structured engineering and 3D depth.
- **Tagline:** *Seven phases. Real files. Zero black boxes.*
- **Voice:** Direct, calm, honest, concrete. Never use fake urgency, fabricated stats, or buzzword filler.

## Asset Inventory

| Asset | Path |
| --- | --- |
| Icon (dark canvas) | `docs/assets/branding/logo-icon.svg` · `public/branding/logo-icon.svg` |
| Horizontal lockup (dark) | `docs/assets/branding/logo-horizontal-dark.svg` · `public/branding/logo-horizontal-dark.svg` |
| Horizontal lockup (light) | `docs/assets/branding/logo-horizontal-light.svg` · `public/branding/logo-horizontal-light.svg` |
| Monochrome (dark / white) | `docs/assets/branding/logo-mono-dark.svg` · `logo-mono-white.svg` |
| Wordmark | `docs/assets/branding/logo-wordmark.svg` |
| GitHub banner | `docs/assets/banners/github-banner.svg` · `public/branding/github-banner.svg` |
| Favicon | `public/favicon.svg` |

*Note: PNG rasterized assets (`apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `og-image.png`) require an external SVG rasterizer (e.g. CairoSVG, Inkscape, or Sharp).*

## Color Tokens

### Dark Studio (Platform UI)
- Void Background: `#060b16`
- Glass Surface: `rgba(15, 23, 42, 0.72)`
- Glass Border: `rgba(148, 163, 184, 0.20)`
- Primary Accent (Sky): `#38bdf8`
- Secondary Accent (Iris): `#818cf8`
- Text Primary / Muted: `#f1f5f9` / `#94a3b8`

### Light Documentation Palette
- Paper Background: `#faf8f4` · Surface: `#ffffff` · Ink: `#171614` · Accent: `#0284c7`

### Semantic Status
- Success: `#34d399` · Warning: `#fbbf24` · Error: `#fb7185` · Info: `#38bdf8`

## Typography & Layout

- Sans stack: `Inter`, `Segoe UI`, `system-ui`, sans-serif (`-0.03em` display tracking).
- Monospace reserved for paths, routes, code, commit hashes, and token counters.
- Cards `16px–24px`, controls `10px–12px`, pills `9999px`.
- Respect `prefers-reduced-motion` across all 3D transitions.
