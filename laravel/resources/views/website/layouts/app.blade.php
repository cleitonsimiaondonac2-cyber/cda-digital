<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'CDA Digital') - Câmara dos Despachantes Aduaneiros de Moçambique</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#000000">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased min-h-screen flex flex-col">
<header id="topo">
    @include('website.layouts.topo')
    @include('website.layouts.cabecalho')
    <div class="mega-barra">
        <div class="max-w-6xl mx-auto px-4">
            @include('website.layouts.nav')
        </div>
    </div>
</header>

<main class="flex-1 w-full max-w-6xl mx-auto px-4 py-8">
    @if (session('estado'))
        <div class="mb-6 rounded border border-green-300 bg-green-50 text-green-900 px-4 py-3">{{ session('estado') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-6 rounded border border-red-300 bg-red-50 text-red-900 px-4 py-3">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('conteudo')
</main>

@include('website.layouts.rodape')
@include('website.layouts.assistente')
@include('website.layouts.cookies')
</body>
</html>
