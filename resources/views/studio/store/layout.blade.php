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
        @hasSection('store-masthead')
            @yield('store-masthead')
        @else
            <header class="store-heading">
                <h1>{{ $title }}</h1>
                @yield('store-header')
            </header>
        @endif
        @if (\App\Support\StoreSettings::demoMode())
            <p class="store-demo-message">{{ __('store.demo_notice') }}</p>
        @endif
        @if (session('store_status') || request()->routeIs('*.store.cart'))
            <p class="store-notice" role="status" @if (request()->routeIs('*.store.cart')) data-cart-page-status @endif @if (! session('store_status')) hidden @endif>{{ session('store_status') }}</p>
        @endif
        @if ($errors->any())
            <div class="store-notice is-error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('store-content')
    </section>
@endsection
