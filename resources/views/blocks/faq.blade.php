@php $twoCol = ($variant ?? 'accordion') === 'two-column'; @endphp
<section id="faq" class="border-t px-6 py-16 md:py-24" style="border-color: var(--wb-border);">
    <div class="mx-auto max-w-6xl">
        <h2 class="text-3xl font-semibold tracking-tight" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $props['heading'] ?? '' }}</h2>
        @if ($twoCol)
            <div class="mt-10 grid gap-8 md:grid-cols-2">
                @foreach ($props['items'] ?? [] as $item)
                    <div>
                        <h3 class="text-base font-semibold" style="color: var(--wb-text);">{{ $item['question'] ?? '' }}</h3>
                        <p class="mt-2 text-sm leading-relaxed" style="color: var(--wb-muted);">{{ $item['answer'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-10 max-w-3xl divide-y border-y" style="border-color: var(--wb-border);">
                @foreach ($props['items'] ?? [] as $idx => $item)
                    <details class="py-5" {{ $idx === 0 ? 'open' : '' }}>
                        <summary class="cursor-pointer list-none text-base font-semibold" style="color: var(--wb-text);">
                            <div class="flex items-center justify-between gap-4">
                                <span>{{ $item['question'] ?? '' }}</span>
                                <span style="color: var(--wb-muted);">+</span>
                            </div>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed" style="color: var(--wb-muted);">{{ $item['answer'] ?? '' }}</p>
                    </details>
                @endforeach
            </div>
        @endif
    </div>
</section>
