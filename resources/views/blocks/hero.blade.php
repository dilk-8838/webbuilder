@php
    use App\Services\SiteValidator;
    $safeImage = !empty($props['imageUrl']) ? SiteValidator::sanitizeUrl($props['imageUrl'], '') : '';
    $isCentered = ($variant ?? 'split') === 'centered';
    $isMinimal = ($variant ?? 'split') === 'minimal';
@endphp
<section id="hero" class="px-6 {{ $isMinimal ? 'py-20 md:py-28' : 'py-16 md:py-24' }}">
    @if ($isMinimal)
        <div class="mx-auto max-w-4xl">
            <h1 class="text-4xl font-semibold leading-[1.1] tracking-tight md:text-6xl" style="font-family: var(--wb-font-heading); color: var(--wb-text);">
                {{ $props['headline'] ?? '' }}
            </h1>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed" style="color: var(--wb-muted);">{{ $props['subheadline'] ?? '' }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                @if (!empty($props['primaryCtaLabel']))
                    <a href="{{ SiteValidator::sanitizeUrl($props['primaryCtaHref'] ?? '#contact') }}" class="inline-flex items-center justify-center px-6 py-3 text-sm font-semibold hover:opacity-90" style="background-color: var(--wb-accent); color: var(--wb-accent-text); border-radius: var(--wb-radius-button);">{{ $props['primaryCtaLabel'] }}</a>
                @endif
                @if (!empty($props['secondaryCtaLabel']))
                    <a href="{{ SiteValidator::sanitizeUrl($props['secondaryCtaHref'] ?? '#features') }}" class="inline-flex items-center justify-center border px-6 py-3 text-sm font-medium hover:opacity-80" style="border-color: var(--wb-border); background-color: var(--wb-surface); color: var(--wb-text); border-radius: var(--wb-radius-button);">{{ $props['secondaryCtaLabel'] }}</a>
                @endif
            </div>
        </div>
    @elseif ($isCentered)
        <div class="mx-auto max-w-3xl text-center">
            <h1 class="text-4xl font-semibold leading-[1.1] tracking-tight md:text-5xl" style="font-family: var(--wb-font-heading); color: var(--wb-text);">
                {{ $props['headline'] ?? '' }}
            </h1>
            <p class="mx-auto mt-5 max-w-2xl text-lg leading-relaxed" style="color: var(--wb-muted);">{{ $props['subheadline'] ?? '' }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @if (!empty($props['primaryCtaLabel']))
                    <a href="{{ SiteValidator::sanitizeUrl($props['primaryCtaHref'] ?? '#contact') }}" class="inline-flex items-center justify-center px-6 py-3 text-sm font-semibold hover:opacity-90" style="background-color: var(--wb-accent); color: var(--wb-accent-text); border-radius: var(--wb-radius-button);">{{ $props['primaryCtaLabel'] }}</a>
                @endif
                @if (!empty($props['secondaryCtaLabel']))
                    <a href="{{ SiteValidator::sanitizeUrl($props['secondaryCtaHref'] ?? '#features') }}" class="inline-flex items-center justify-center border px-6 py-3 text-sm font-medium hover:opacity-80" style="border-color: var(--wb-border); background-color: var(--wb-surface); color: var(--wb-text); border-radius: var(--wb-radius-button);">{{ $props['secondaryCtaLabel'] }}</a>
                @endif
            </div>
            @if ($safeImage !== '')
                <div class="mt-12">
                    <img src="{{ $safeImage }}" alt="{{ $props['imageAlt'] ?? 'Hero image' }}" class="h-72 w-full object-cover md:h-96" style="border-radius: var(--wb-radius-card); border: 1px solid var(--wb-border);" />
                </div>
            @endif
        </div>
    @else
        <div class="mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <h1 class="text-4xl font-semibold leading-[1.1] tracking-tight md:text-5xl" style="font-family: var(--wb-font-heading); color: var(--wb-text);">
                    {{ $props['headline'] ?? '' }}
                </h1>
                <p class="mt-5 max-w-xl text-lg leading-relaxed" style="color: var(--wb-muted);">{{ $props['subheadline'] ?? '' }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @if (!empty($props['primaryCtaLabel']))
                        <a href="{{ SiteValidator::sanitizeUrl($props['primaryCtaHref'] ?? '#contact') }}" class="inline-flex items-center justify-center px-6 py-3 text-sm font-semibold hover:opacity-90" style="background-color: var(--wb-accent); color: var(--wb-accent-text); border-radius: var(--wb-radius-button);">{{ $props['primaryCtaLabel'] }}</a>
                    @endif
                    @if (!empty($props['secondaryCtaLabel']))
                        <a href="{{ SiteValidator::sanitizeUrl($props['secondaryCtaHref'] ?? '#features') }}" class="inline-flex items-center justify-center border px-6 py-3 text-sm font-medium hover:opacity-80" style="border-color: var(--wb-border); background-color: var(--wb-surface); color: var(--wb-text); border-radius: var(--wb-radius-button);">{{ $props['secondaryCtaLabel'] }}</a>
                    @endif
                </div>
            </div>
            <div class="wb-3d-stage lg:col-span-5">
                @if ($safeImage !== '')
                    <img src="{{ $safeImage }}" alt="{{ $props['imageAlt'] ?? 'Hero image' }}" class="wb-3d-card h-72 w-full object-cover md:h-96" style="border-radius: var(--wb-radius-card); border: 1px solid var(--wb-border);" />
                @else
                    <div class="wb-3d-card flex h-64 w-full flex-col justify-between p-6 md:h-80" style="background-color: var(--wb-surface-alt); border: 1px solid var(--wb-border); border-radius: var(--wb-radius-card); box-shadow: 0 32px 64px -26px color-mix(in srgb, var(--wb-accent) 42%, transparent);">
                        <div class="wb-3d-float flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--wb-accent);"></span>
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--wb-border);"></span>
                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--wb-border);"></span>
                        </div>
                        <div class="wb-3d-float space-y-3">
                            <div class="h-3 w-2/3 rounded" style="background-color: var(--wb-accent); opacity: 0.35;"></div>
                            <div class="h-3 w-full rounded" style="background-color: var(--wb-border);"></div>
                            <div class="h-3 w-4/5 rounded" style="background-color: var(--wb-border);"></div>
                        </div>
                        <div class="wb-3d-float grid grid-cols-3 gap-3">
                            <div class="h-14" style="background-color: var(--wb-surface); border: 1px solid var(--wb-border); border-radius: var(--wb-radius-badge);"></div>
                            <div class="h-14" style="background-color: var(--wb-surface); border: 1px solid var(--wb-border); border-radius: var(--wb-radius-badge);"></div>
                            <div class="h-14" style="background-color: var(--wb-surface); border: 1px solid var(--wb-border); border-radius: var(--wb-radius-badge);"></div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</section>
