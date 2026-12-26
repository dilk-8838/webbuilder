@php
    use App\Services\SiteTemplates;
    use App\Services\ThemePresets;

    $theme = $document['theme'] ?? ThemePresets::getTokens('atelier-paper');
    $cssVars = ThemePresets::inlineCssVars($theme);
    $sections = $document['pages'][0]['sections'] ?? [];
    $labels = SiteTemplates::sectionLabels();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $document['seo']['title'] ?? $document['siteName'] ?? 'Website' }}</title>
    <meta name="description" content="{{ $document['seo']['description'] ?? '' }}" />
    @vite(['resources/css/app.css'])
    <style>
        html, body { margin: 0; padding: 0; }
        .wb-root {
            {{ $cssVars }}
            background-color: var(--wb-bg);
            color: var(--wb-text);
            font-family: var(--wb-font-body);
            min-height: 100vh;
            width: 100%;
            position: relative;
            overflow-x: hidden;
        }
        .wb-ambient-grid {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            opacity: 0.28;
            background-image:
                radial-gradient(circle at 20% 15%, color-mix(in srgb, var(--wb-accent) 26%, transparent), transparent 42%),
                radial-gradient(circle at 82% 75%, color-mix(in srgb, var(--wb-accent) 18%, transparent), transparent 46%),
                linear-gradient(to right, color-mix(in srgb, var(--wb-border) 55%, transparent) 1px, transparent 1px),
                linear-gradient(to bottom, color-mix(in srgb, var(--wb-border) 55%, transparent) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 64px 64px, 64px 64px;
            mask-image: radial-gradient(circle at 50% 35%, black 25%, transparent 82%);
            -webkit-mask-image: radial-gradient(circle at 50% 35%, black 25%, transparent 82%);
        }
        .wb-root > :not(.wb-ambient-grid) { position: relative; z-index: 1; }
        .wb-3d-stage { perspective: 1200px; }
        .wb-3d-card {
            transform-style: preserve-3d;
            transform: perspective(1000px) rotateX(var(--rx, 0deg)) rotateY(var(--ry, 0deg));
            transition: transform 240ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 240ms ease;
            box-shadow: 0 20px 44px -22px color-mix(in srgb, var(--wb-text) 28%, transparent);
            will-change: transform;
        }
        .wb-3d-card:hover {
            box-shadow: 0 28px 58px -20px color-mix(in srgb, var(--wb-accent) 32%, transparent);
        }
        .wb-3d-float {
            transform: translateZ(18px);
        }
        .wb-selectable {
            position: relative;
            cursor: pointer;
            outline: 1px solid transparent;
            outline-offset: -2px;
            transition: outline-color 120ms ease;
        }
        .wb-selectable:hover { outline: 1px dashed rgba(56, 189, 248, 0.65); }
        .wb-selectable.is-selected { outline: 2px solid #38bdf8; }
        .wb-badge {
            display: none;
            position: absolute;
            top: 8px;
            left: 12px;
            z-index: 30;
            background: #0ea5e9;
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 4px;
            pointer-events: none;
        }
        .wb-selectable:hover .wb-badge,
        .wb-selectable.is-selected .wb-badge { display: inline-block; }
    </style>
</head>
<body class="antialiased">
    <div class="wb-root">
        <div class="wb-ambient-grid" aria-hidden="true"></div>
        @foreach ($sections as $section)
            @php
                $type = $section['type'] ?? '';
                $variant = $section['variant'] ?? '';
                $props = $section['props'] ?? [];
                $secId = $section['id'] ?? '';
                $isSelected = !empty($editable) && ($selectedSectionId ?? null) === $secId;
            @endphp

            @if (!empty($editable))
                <div
                    class="wb-selectable {{ $isSelected ? 'is-selected' : '' }}"
                    data-section-id="{{ $secId }}"
                    onclick="event.preventDefault(); window.parent.postMessage({ type: 'WB_SELECT_SECTION', sectionId: this.dataset.sectionId }, window.location.origin);"
                >
                    <span class="wb-badge">{{ $labels[$type] ?? ucfirst($type) }}</span>
                    @includeIf('blocks.'.$type, ['props' => $props, 'variant' => $variant, 'site' => $site, 'interactiveForms' => false])
                </div>
            @else
                @includeIf('blocks.'.$type, ['props' => $props, 'variant' => $variant, 'site' => $site, 'interactiveForms' => $interactiveForms ?? false])
            @endif
        @endforeach
    </div>

    <script>
        (function () {
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            document.querySelectorAll('.wb-3d-card').forEach(function (card) {
                card.addEventListener('pointermove', function (e) {
                    var r = card.getBoundingClientRect();
                    var px = (e.clientX - r.left) / r.width;
                    var py = (e.clientY - r.top) / r.height;
                    card.style.setProperty('--rx', ((0.5 - py) * 10).toFixed(2) + 'deg');
                    card.style.setProperty('--ry', ((px - 0.5) * 10).toFixed(2) + 'deg');
                });
                card.addEventListener('pointerleave', function () {
                    card.style.setProperty('--rx', '0deg');
                    card.style.setProperty('--ry', '0deg');
                });
            });
        })();
    </script>
</body>
</html>
