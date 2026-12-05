@extends('studio.layout')

@section('content')
    <article class="shell store-page">
        <header class="store-heading">
            <h1>{{ $title }}</h1>
            <a class="text-link" href="{{ route($locale.'.catalog') }}">{{ __('store.continue_shopping') }}</a>
        </header>
        @if ($practice)
            <p class="store-demo-message">{{ __('store.demo_notice') }}</p>
        @endif
        <div class="store-columns">
            <div class="store-stack">
                <section class="store-card">
                    <h2>{{ __('store.help.delivery') }}</h2>
                    <p>{{ __('store.help.delivery_details') }}</p>
                    @if ($shippingFee !== null)
                        <p>{{ __('store.help.shipping_fee', ['fee' => \Illuminate\Support\Number::format($shippingFee, locale: $locale)]) }}</p>
                    @endif
                    @if (filled($deliveryTiming))
                        <p class="store-text">{{ $deliveryTiming }}</p>
                    @endif
                    <p>{{ __('store.help.tracking') }}</p>
                    <a class="text-link" href="{{ route($locale.'.store.account') }}">{{ __('store.account') }}</a>
                </section>
                <section class="store-card">
                    <h2>{{ __('store.payment_method') }}</h2>
                    @if ($practice)
                        <p>{{ __('store.practice_checkout') }}</p>
                    @else
                        <p>{{ __('store.help.payment', ['hours' => \Illuminate\Support\Number::format($receiptHours, locale: $locale)]) }}</p>
                        <p>{{ __('store.payment_after_customization') }}</p>
                    @endif
                </section>
            </div>
            <div class="store-stack">
                <section class="store-card">
                    <h2>{{ __('store.help.returns') }}</h2>
                    @if (filled($returnsPolicy))
                        <p class="store-text">{{ $returnsPolicy }}</p>
                    @endif
                    <p>{{ __('store.help.order_support') }}</p>
                </section>
                <section class="store-card">
                    <h2>{{ __('store.help.product_support') }}</h2>
                    <p>{{ __('store.help.product_support_details') }}</p>
                    <div class="store-actions">
                        <a class="button button-outline" href="{{ route($locale.'.guides') }}">{{ __('studio.guides') }}</a>
                        <a class="button button-primary" href="{{ route($locale.'.store.login', ['next' => 'support']) }}">{{ __('store.contact') }}</a>
                    </div>
                </section>
            </div>
        </div>
    </article>
@endsection
