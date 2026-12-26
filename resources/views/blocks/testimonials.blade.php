@php
    $spotlight = ($variant ?? 'cards') === 'spotlight';
    $items = $props['items'] ?? [];
@endphp
<section id="testimonials" class="border-t px-6 py-16 md:py-24" style="background-color: var(--wb-surface-alt); border-color: var(--wb-border);">
    <div class="mx-auto max-w-6xl">
        <h2 class="text-3xl font-semibold tracking-tight" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $props['heading'] ?? '' }}</h2>
        @if ($spotlight && isset($items[0]))
            <div class="mt-10 max-w-3xl">
                <blockquote class="text-2xl font-medium leading-snug md:text-3xl" style="font-family: var(--wb-font-heading); color: var(--wb-text);">“{{ $items[0]['quote'] ?? '' }}”</blockquote>
                <p class="mt-5 text-sm font-medium" style="color: var(--wb-muted);">{{ $items[0]['author'] ?? '' }}@if(!empty($items[0]['role'])) · {{ $items[0]['role'] }}@endif</p>
            </div>
        @else
            <div class="wb-3d-stage mt-10 grid gap-6 md:grid-cols-2">
                @foreach ($items as $item)
                    <figure class="wb-3d-card border p-6" style="background-color: var(--wb-surface); border-color: var(--wb-border); border-radius: var(--wb-radius-card);">
                        <blockquote class="wb-3d-float text-base leading-relaxed" style="color: var(--wb-text);">“{{ $item['quote'] ?? '' }}”</blockquote>
                        <figcaption class="mt-4 text-sm" style="color: var(--wb-muted);">
                            <span class="font-semibold" style="color: var(--wb-text);">{{ $item['author'] ?? '' }}</span>@if(!empty($item['role'])) · {{ $item['role'] }}@endif
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </div>
</section>
