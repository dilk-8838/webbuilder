@php
    use App\Services\SiteValidator;
    $minimal = ($variant ?? 'columns') === 'minimal';
@endphp
<footer class="border-t px-6 py-12" style="background-color: var(--wb-bg); border-color: var(--wb-border);">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-base font-semibold" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $props['brand'] ?? '' }}</p>
            @if (!$minimal && !empty($props['tagline']))
                <p class="mt-1 text-sm" style="color: var(--wb-muted);">{{ $props['tagline'] }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-5 text-sm" style="color: var(--wb-muted);">
            @foreach ($props['links'] ?? [] as $link)
                <a href="{{ SiteValidator::sanitizeUrl($link['href'] ?? '#') }}" class="hover:opacity-75">{{ $link['label'] ?? '' }}</a>
            @endforeach
        </div>
        <p class="text-xs" style="color: var(--wb-muted);">{{ $props['copyright'] ?? '' }}</p>
    </div>
</footer>
