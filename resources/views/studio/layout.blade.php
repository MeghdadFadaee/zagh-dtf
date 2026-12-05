<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ __('studio.brand') }}</title>
    <meta name="description" content="{{ $description }}">
    @if (($draft ?? false) || ($privatePage ?? false))
        <meta name="robots" content="noindex, nofollow">
    @else
        <link rel="canonical" href="{{ $alternates[$locale] }}">
        @foreach ($alternates as $language => $url)
            <link rel="alternate" hreflang="{{ $language }}" href="{{ $url }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ $alternates['fa'] }}">
        <meta name="robots" content="max-image-preview:large">
        <meta property="og:type" content="{{ $shareType ?? 'website' }}">
        <meta property="og:site_name" content="{{ __('studio.brand') }}">
        <meta property="og:title" content="{{ $title }} · {{ __('studio.brand') }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ $alternates[$locale] }}">
        <meta property="og:locale" content="{{ $locale === 'fa' ? 'fa_IR' : 'en_US' }}">
        <meta property="og:locale:alternate" content="{{ $locale === 'fa' ? 'en_US' : 'fa_IR' }}">
        <meta property="og:image" content="{{ $shareImage }}">
        <meta property="og:image:alt" content="{{ $shareImageAlt }}">
        <meta name="twitter:card" content="summary">
        @if ($structuredData)
            <script type="application/ld+json">{!! \Illuminate\Support\Js::encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif
    @endif
    <link rel="preload" href="{{ asset('fonts/vazirmatn.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('fonts/studio-font.css') }}">
    <link rel="stylesheet" href="{{ asset('zagh/wordmark.css') }}">
    <link rel="icon" href="{{ asset('zagh/raven-favicon.png') }}" type="image/png">
    @vite(['resources/css/studio.css', 'resources/js/navigation.ts', 'resources/js/preview.ts', 'resources/js/store.ts'])
</head>
<body>
    <a class="skip-link" href="#content">{{ __('studio.navigation.skip') }}</a>
    @include('studio.navigation')
    <main id="content" tabindex="-1">
        @yield('content')
    </main>
    @include('studio.footer')
</body>
</html>
