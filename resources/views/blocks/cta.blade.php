@php
    use App\Services\SiteValidator;
    $isCard = ($variant ?? 'banner') === 'card';
@endphp
<section id="cta" class="wb-3d-stage border-t px-6 py-16 md:py-20" style="border-color: var(--wb-border);">
    <div class="mx-auto max-w-6xl {{ $isCard ? 'wb-3d-card border p-8 md:p-12' : 'py-4' }}" @if($isCard) style="background-color: var(--wb-surface); border-color: var(--wb-border); border-radius: var(--wb-radius-card);" @endif>
        <div class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-semibold tracking-tight" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $props['heading'] ?? '' }}</h2>
                @if (!empty($props['subheading']))
                    <p class="mt-3 text-base" style="color: var(--wb-muted);">{{ $props['subheading'] }}</p>
                @endif
            </div>
            <a href="{{ SiteValidator::sanitizeUrl($props['buttonHref'] ?? '#contact') }}" class="inline-flex shrink-0 items-center justify-center px-6 py-3 text-sm font-semibold hover:opacity-90" style="background-color: var(--wb-accent); color: var(--wb-accent-text); border-radius: var(--wb-radius-button);">
                {{ $props['buttonLabel'] ?? 'Get started' }}
            </a>
        </div>
    </div>
</section>
