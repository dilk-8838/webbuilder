<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    @include('partials.seo')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#060b16] text-slate-100 antialiased">
    @yield('content')
</body>
</html>
