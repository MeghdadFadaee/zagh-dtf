@extends('studio.store.layout', ['title' => __('store.checkout')])
@section('store-header')
    <a class="text-link" href="{{ route(app()->getLocale().'.store.cart') }}">{{ __('store.back_cart') }}</a>
@endsection
@section('store-content')
    @php($locale = app()->getLocale())
    @if (! $quote['items'])
        <div class="store-card store-narrow">
            <p>{{ __('store.empty_cart') }}</p>
            <a class="button button-primary" href="{{ route($locale.'.catalog') }}">{{ __('store.add_collection') }}</a>
        </div>
    @else
        <div class="store-columns">
            <aside class="store-card store-summary">
                <h2>{{ __('store.order_summary') }}</h2>
                <ul class="store-line-items">
                    @foreach ($quote['items'] as $item)
                        @php($collection = $item['collection'])
                        <li>@include('studio.store.cart-item')</li>
                    @endforeach
                </ul>
                @include('studio.store.totals', ['subtotal' => $quote['subtotal'], 'total' => $quote['subtotal'] + $shipping])
                @if ($acceptingOrders)
                    <div class="store-payment-preview">
                        <h3>{{ __('store.payment_method') }}</h3>
                        <strong>{{ __($practice ? 'store.practice_payment' : 'store.card_transfer') }}</strong>
                        @if ($practice)
                            <p>{{ __('store.practice_checkout') }}</p>
                        @else
                            <p>{{ __(filled($review['customization'] ?? null) ? 'store.payment_after_customization' : 'store.payment_after_order') }}</p>
                        @endif
                    </div>
                @endif
                <a class="text-link" href="{{ route($locale.'.shopping-help') }}">{{ __('store.help.title') }}</a>
            </aside>

            <div class="store-card store-checkout-stage">
                @if (! $acceptingOrders)
                    <p>{{ __('store.unavailable') }}</p>
                    <a class="text-link" href="{{ route($locale.'.store.login', ['next' => 'support']) }}">{{ __('store.contact') }}</a>
                @elseif ($review)
                    <h2>{{ __('store.delivery') }}</h2>
                    <p class="store-address">{{ implode('، ', [$review['address']['recipient'], $review['address']['province'], $review['address']['city'], $review['address']['street']]) }} · <bdi dir="ltr">{{ $review['address']['postal_code'] }}</bdi></p>
                    @if (filled($review['customization']))
                        <p><strong>{{ __('store.customization') }}</strong></p>
                        <p class="store-text">{{ $review['customization'] }}</p>
                    @endif
                    <a class="text-link" href="{{ route($locale.'.store.checkout', ['edit' => 1]) }}">{{ __('store.edit') }}</a>
                    @if ($customer)
                        <form class="store-form store-divider" method="post" action="{{ route($locale.'.store.place') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $review['token'] }}">
                            <button class="button button-primary">{{ __($practice || filled($review['customization']) ? 'store.custom_place' : 'store.place') }}</button>
                        </form>
                    @else
                        <div class="store-divider">
                            <h2>{{ __('store.sign_in') }}</h2>
                            <p>{{ __('store.checkout_sign_in') }}</p>
                            @include('studio.store.otp', ['destination' => 'checkout'])
                        </div>
                    @endif
                @elseif ($quote['available'])
                    <h2>{{ __('store.delivery') }}</h2>
                    <p>{{ __('store.address_country') }}</p>
                    <form class="store-form" method="post" action="{{ route($locale.'.store.review') }}">
                        @csrf
                        @include('studio.store.address-fields')
                        <label>{{ __('store.customization') }}
                            <small>{{ __('store.customization_hint') }}</small>
                            <textarea name="customization" maxlength="1000" rows="3">{{ old('customization', $customization) }}</textarea>
                        </label>
                        <label class="store-check">
                            <input type="checkbox" name="save_address" value="1" @checked(old('save_address', $saveAddress))>
                            {{ __('store.save_address') }}
                        </label>
                        <button class="button button-primary">{{ __('store.review') }}</button>
                    </form>
                @else
                    <p>{{ __('store.cart_fix_items') }}</p>
                    <a class="button button-outline" href="{{ route($locale.'.store.cart') }}">{{ __('store.back_cart') }}</a>
                @endif
            </div>
        </div>
    @endif
@endsection
