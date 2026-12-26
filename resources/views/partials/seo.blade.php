@php
    $seoTitle = trim($__env->yieldContent('title', 'TenMin — 3D AI Website Builder & 7-Phase SDLC Engine'));
    $seoDesc = trim($__env->yieldContent('description', 'Seven phases. Real files. Zero black boxes. Build responsive websites in living 3D space with Laravel 13, SQLite, and pluggable AI models.'));
    $seoCanonical = trim($__env->yieldContent('canonical', url()->current()));
    $seoImage = trim($__env->yieldContent('og_image', url('/branding/github-banner.svg')));
    $seoType = trim($__env->yieldContent('og_type', 'website'));
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDesc }}" />
<link rel="canonical" href="{{ $seoCanonical }}" />
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
<link rel="alternate icon" href="{{ asset('favicon.ico') }}" />
<link rel="manifest" href="{{ asset('site.webmanifest') }}" />
<meta name="theme-color" content="#060b16" />
<meta property="og:site_name" content="TenMin" />
<meta property="og:type" content="{{ $seoType }}" />
<meta property="og:title" content="{{ $seoTitle }}" />
<meta property="og:description" content="{{ $seoDesc }}" />
<meta property="og:url" content="{{ $seoCanonical }}" />
<meta property="og:image" content="{{ $seoImage }}" />
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="{{ $seoTitle }}" />
<meta name="twitter:description" content="{{ $seoDesc }}" />
<meta name="twitter:image" content="{{ $seoImage }}" />
@if (request()->routeIs('home'))
@php
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'SoftwareApplication',
        'name' => 'TenMin',
        'applicationCategory' => 'DeveloperApplication',
        'operatingSystem' => 'Web',
        'description' => $seoDesc,
        'url' => url('/'),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
