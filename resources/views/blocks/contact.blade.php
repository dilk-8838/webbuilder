@php
    use App\Services\SiteValidator;
    $compact = ($variant ?? 'split-form') === 'compact';
    $action = !empty($interactiveForms) && isset($site) ? route('live.contact', $site->slug) : '#contact';
@endphp
<section id="contact" class="border-t px-6 py-16 md:py-24" style="background-color: var(--wb-surface-alt); border-color: var(--wb-border);">
    <div class="mx-auto max-w-6xl {{ $compact ? 'max-w-xl' : 'grid gap-10 lg:grid-cols-12' }}">
        <div class="{{ $compact ? 'mb-8 text-center' : 'lg:col-span-5' }}">
            <h2 class="text-3xl font-semibold tracking-tight" style="font-family: var(--wb-font-heading); color: var(--wb-text);">{{ $props['heading'] ?? '' }}</h2>
            @if (!empty($props['subheading']))
                <p class="mt-3 text-base leading-relaxed" style="color: var(--wb-muted);">{{ $props['subheading'] }}</p>
            @endif
            @if (!empty($props['email']) || !empty($props['location']))
                <div class="mt-6 space-y-2 text-sm" style="color: var(--wb-muted);">
                    @if (!empty($props['email']))
                        <p><a href="{{ SiteValidator::sanitizeUrl('mailto:'.$props['email']) }}" class="underline">{{ $props['email'] }}</a></p>
                    @endif
                    @if (!empty($props['location']))
                        <p>{{ $props['location'] }}</p>
                    @endif
                </div>
            @endif
        </div>
        <div class="wb-3d-stage {{ $compact ? '' : 'lg:col-span-7' }}">
            <form method="POST" action="{{ $action }}" class="wb-3d-card space-y-4 border p-6" style="background-color: var(--wb-surface); border-color: var(--wb-border); border-radius: var(--wb-radius-card);">
                @if (!empty($interactiveForms))
                    @csrf
                @endif
                <div>
                    <label class="mb-1.5 block text-sm font-medium" style="color: var(--wb-text);">Name</label>
                    <input type="text" name="name" required placeholder="Your name" class="w-full border px-3 py-2 text-sm outline-none" style="background-color: var(--wb-bg); border-color: var(--wb-border); color: var(--wb-text); border-radius: var(--wb-radius-badge);" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium" style="color: var(--wb-text);">Email</label>
                    <input type="email" name="email" required placeholder="you@example.com" class="w-full border px-3 py-2 text-sm outline-none" style="background-color: var(--wb-bg); border-color: var(--wb-border); color: var(--wb-text); border-radius: var(--wb-radius-badge);" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium" style="color: var(--wb-text);">Message</label>
                    <textarea name="message" rows="4" required placeholder="How can we help?" class="w-full border px-3 py-2 text-sm outline-none" style="background-color: var(--wb-bg); border-color: var(--wb-border); color: var(--wb-text); border-radius: var(--wb-radius-badge);"></textarea>
                </div>
                <button type="{{ !empty($interactiveForms) ? 'submit' : 'button' }}" class="inline-flex w-full items-center justify-center px-5 py-2.5 text-sm font-semibold hover:opacity-90" style="background-color: var(--wb-accent); color: var(--wb-accent-text); border-radius: var(--wb-radius-button);">
                    {{ $props['submitLabel'] ?? 'Send message' }}
                </button>
                @if (session('contact_sent'))
                    <p class="text-sm font-medium" style="color: var(--wb-accent);">Message received. Thank you for reaching out.</p>
                @endif
            </form>
        </div>
    </div>
</section>
