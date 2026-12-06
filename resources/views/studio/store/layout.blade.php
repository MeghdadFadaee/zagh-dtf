@php
    $locale = app()->getLocale();
    $alternateLocale = $locale === 'fa' ? 'en' : 'fa';
    $activeRoute = request()->route();
    $routeSuffix = str($activeRoute->getName())->after('.');
    $alternateParameters = $activeRoute->parameters();
    if (in_array(request()->query('next'), ['support', 'checkout', 'orders', 'profile'], true)) {
        $alternateParameters['next'] = request()->query('next');
    }
@endphp
@extends('studio.layout', [
    'privatePage' => true,
    'description' => $title,
    'languageSwitchUrl' => route($alternateLocale.'.'.$routeSuffix, $alternateParameters),
])
@section('content')
    <section class="shell store-page @yield('store-page-class')">
        @yield('store-navigation')
        @section('store-masthead')
            <header class="store-heading">
                <h1>{{ $title }}</h1>
                @yield('store-header')
            </header>
        @show
        @unless ($inlineStoreNotices ?? false)
            @include('studio.store.notices')
        @endunless
        @yield('store-content')
    </section>
@endsection
