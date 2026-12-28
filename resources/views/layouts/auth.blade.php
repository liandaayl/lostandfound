<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LostFound Campus')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .tk-pub-canvas {
            background:
                radial-gradient(circle at 14% 10%, rgba(219, 234, 254, 0.72) 0%, rgba(248, 250, 252, 0) 42%),
                radial-gradient(circle at 86% 14%, rgba(224, 242, 254, 0.75) 0%, rgba(248, 250, 252, 0) 44%),
                radial-gradient(circle at 50% 94%, rgba(219, 234, 254, 0.45) 0%, rgba(248, 250, 252, 0) 52%),
                #F4F7FB;
        }
        .tk-glass {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(226, 232, 240, 0.95);
            box-shadow: 0 12px 32px -12px rgba(15, 23, 42, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04);
        }
    </style>
</head>
<body class="tk-pub-canvas min-h-screen flex flex-col items-center justify-center p-4 text-[#0F172A]">
    <div class="w-full @yield('card_width', 'max-w-md')">
        @if (session('success') || session('error') || session('info') || $errors->any())
            <div class="mb-4">
                @include('partials.toast')
            </div>
        @endif

        @yield('content')

        <p class="mt-5 text-center text-xs text-slate-500">
            <a href="{{ route('home') }}" class="font-medium text-slate-600 transition hover:text-blue-600">
                &larr; Kembali ke Beranda
            </a>
        </p>
    </div>
</body>
</html>
