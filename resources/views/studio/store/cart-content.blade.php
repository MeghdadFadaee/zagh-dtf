@if (! $quote['items'])
    <div class="store-card store-narrow">
        <h2>{{ __('store.cart_empty_title') }}</h2>
        <p>{{ __('store.empty_cart') }}</p>
        <a class="button button-primary" href="{{ route($locale.'.catalog') }}" data-cart-browse>{{ __('store.add_collection') }}</a>
    </div>
@else
    <div class="store-columns store-cart-columns">
        <section class="store-card">
            <h2>{{ __('store.cart_items') }}</h2>
            <ul class="store-line-items">
                @foreach ($quote['items'] as $item)
                    @php($collection = $item['collection'])
                    <li>
                        @include('studio.store.cart-item')
                        @include('studio.store.cart-quantity')
                        @unless ($item['available'])
                            <p class="store-item-error">{{ __('store.item_unavailable') }}</p>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </section>
        <aside class="store-card store-summary">
            <h2>{{ __('store.order_summary') }}</h2>
            @include('studio.store.totals', ['subtotal' => $quote['subtotal'], 'total' => $quote['subtotal'] + $shipping])
            @if (! $acceptingOrders)
                <p>{{ __('store.unavailable') }}</p>
                <a class="text-link" href="{{ route($locale.'.store.support') }}">{{ __('store.contact') }}</a>
            @elseif ($quote['available'])
                <p>{{ __('store.payment_method') }} · <strong>{{ __($practice ? 'store.practice_payment' : 'store.card_transfer') }}</strong></p>
                <a class="button button-primary" href="{{ route($locale.'.store.checkout') }}">{{ __('store.proceed_checkout') }}</a>
            @else
                <p>{{ __('store.cart_fix_items') }}</p>
            @endif
            <a class="text-link" href="{{ route($locale.'.shopping-help') }}">{{ __('store.help.title') }}</a>
        </aside>
    </div>
@endif
