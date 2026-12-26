@php
    use App\Services\SiteValidator;
    $centered = ($variant ?? 'simple') === 'centered';
@endphp
<header class="sticky top-0 z-20 border-b backdrop-blur-sm" style="background-color: color-mix(in srgb, var(--wb-bg) 92%, transparent); border-color: var(--wb-border);">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-4 {{ $centered ? 'flex-col md:flex-row' : '' }}">
        <a href="#" class="text-lg font-semibold tracking-tight" style="font-family: var(--wb-font-heading); color: var(--wb-text);">
            {{ $props['brand'] ?? 'Brand' }}
        </a>
        <nav class="flex flex-wrap items-center gap-6 text-sm" aria-label="Primary navigation">
            @foreach ($props['links'] ?? [] as $link)
                <a href="{{ SiteValidator::sanitizeUrl($link['href'] ?? '#') }}" class="transition-opacity hover:opacity-75" style="color: var(--wb-muted);">
                    {{ $link['label'] ?? '' }}
                </a>
            @endforeach
        </nav>
        @if (!empty($props['ctaLabel']))
            <a href="{{ SiteValidator::sanitizeUrl($props['ctaHref'] ?? '#contact') }}" class="inline-flex shrink-0 items-center justify-center px-4 py-2 text-sm font-medium transition-opacity hover:opacity-90" style="background-color: var(--wb-accent); color: var(--wb-accent-text); border-radius: var(--wb-radius-button);">
                {{ $props['ctaLabel'] }}
            </a>
        @endif
    </div>
</header>
