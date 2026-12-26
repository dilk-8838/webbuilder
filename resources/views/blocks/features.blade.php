@php $alternating = ($variant ?? 'grid-3') === 'alternating'; @endphp
<section id="features" class="border-t px-6 py-16 md:py-24" style="border-color: var(--wb-border);">
    <div class="mx-auto max-w-6xl">
        <div class="max-w-2xl">
            <h2 class="text-3xl font-semibold tracking-tight md:text-4xl" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $props['heading'] ?? '' }}</h2>
            @if (!empty($props['subheading']))
                <p class="mt-3 text-base leading-relaxed md:text-lg" style="color: var(--wb-muted);">{{ $props['subheading'] }}</p>
            @endif
        </div>
        @if ($alternating)
            <div class="mt-12 divide-y" style="border-color: var(--wb-border);">
                @foreach ($props['items'] ?? [] as $item)
                    <div class="grid gap-4 py-8 md:grid-cols-12 md:items-baseline" style="border-color: var(--wb-border);">
                        <h3 class="text-xl font-semibold md:col-span-5" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $item['title'] ?? '' }}</h3>
                        <p class="text-base leading-relaxed md:col-span-7" style="color: var(--wb-muted);">{{ $item['description'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <div class="wb-3d-stage mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($props['items'] ?? [] as $item)
                    <article class="wb-3d-card border p-6" style="background-color: var(--wb-surface); border-color: var(--wb-border); border-radius: var(--wb-radius-card);">
                        <h3 class="wb-3d-float text-lg font-semibold" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $item['title'] ?? '' }}</h3>
                        <p class="mt-2.5 text-sm leading-relaxed" style="color: var(--wb-muted);">{{ $item['description'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
