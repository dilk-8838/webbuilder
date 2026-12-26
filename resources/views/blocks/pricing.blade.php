@php
    use App\Services\SiteValidator;
    $tiers = $props['tiers'] ?? [];
    $twoCol = ($variant ?? 'tiers-3') === 'simple' || count($tiers) === 2;
@endphp
<section id="pricing" class="border-t px-6 py-16 md:py-24" style="border-color: var(--wb-border);">
    <div class="mx-auto max-w-6xl">
        <div class="max-w-2xl">
            <h2 class="text-3xl font-semibold tracking-tight md:text-4xl" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $props['heading'] ?? '' }}</h2>
            @if (!empty($props['subheading']))
                <p class="mt-3 text-base" style="color: var(--wb-muted);">{{ $props['subheading'] }}</p>
            @endif
        </div>
        <div class="wb-3d-stage mt-12 grid gap-6 {{ $twoCol ? 'md:grid-cols-2' : 'md:grid-cols-3' }}">
            @foreach ($tiers as $tier)
                @php $hl = !empty($tier['highlighted']); @endphp
                <div class="wb-3d-card flex flex-col border p-6" style="background-color: var(--wb-surface); border-color: {{ $hl ? 'var(--wb-accent)' : 'var(--wb-border)' }}; border-width: {{ $hl ? '2px' : '1px' }}; border-radius: var(--wb-radius-card);">
                    <h3 class="wb-3d-float text-lg font-semibold" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $tier['name'] ?? '' }}</h3>
                    <p class="mt-3 text-3xl font-semibold tracking-tight" style="color: var(--wb-text);">{{ $tier['price'] ?? '' }}</p>
                    @if (!empty($tier['description']))
                        <p class="mt-2 text-sm" style="color: var(--wb-muted);">{{ $tier['description'] }}</p>
                    @endif
                    <ul class="mt-6 flex-1 space-y-2.5 text-sm" style="color: var(--wb-muted);">
                        @foreach ($tier['features'] ?? [] as $feat)
                            <li class="flex items-start gap-2"><span style="color: var(--wb-accent);">✓</span><span>{{ $feat }}</span></li>
                        @endforeach
                    </ul>
                    <a href="{{ SiteValidator::sanitizeUrl($tier['ctaHref'] ?? '#contact') }}" class="mt-8 inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold hover:opacity-90" style="background-color: {{ $hl ? 'var(--wb-accent)' : 'var(--wb-surface-alt)' }}; color: {{ $hl ? 'var(--wb-accent-text)' : 'var(--wb-text)' }}; border-radius: var(--wb-radius-button);">
                        {{ $tier['ctaLabel'] ?? 'Choose plan' }}
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
