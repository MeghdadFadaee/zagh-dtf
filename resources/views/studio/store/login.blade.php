@extends('studio.store.layout', ['title' => __('store.sign_in'), 'inlineStoreNotices' => true])

@section('store-page-class', 'store-login-page')
@section('store-masthead', '')

@section('store-content')
    <div class="store-login">
        <div class="store-login-form">
            <header>
                <span class="store-page-icon">@include('studio.navigation-icon', ['icon' => 'mobile'])</span>
                <h1>{{ __($challengePhone ? 'store.login_page.verify_title' : 'store.sign_in') }}</h1>
                @unless ($challengePhone)
                    <p>{{ __(match ($destination) {
                        'support' => 'store.login_page.support_intro',
                        'orders', 'profile' => "store.customer_area.{$destination}_sign_in",
                        'checkout' => 'store.checkout_sign_in',
                        default => 'store.login_page.intro',
                    }) }}</p>
                @endunless
            </header>

            @include('studio.store.notices')
            @include('studio.store.otp')
        </div>

        <figure class="store-login-art">
            <img src="{{ asset('zagh/hero.webp') }}" width="1448" height="1086" alt="{{ __('studio.hero_alt') }}">
            <figcaption>{{ __('studio.hero_mockup') }}</figcaption>
        </figure>
    </div>
@endsection
