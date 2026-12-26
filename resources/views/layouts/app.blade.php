<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'TenMin — Build a website in under 10 minutes')</title>
    <meta name="description" content="@yield('description', 'Describe what you offer, refine responsive sections visually, and publish straight from SQLite + Laravel.')" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#faf8f4] text-[#171614] antialiased">
    @yield('content')
</body>
</html>
