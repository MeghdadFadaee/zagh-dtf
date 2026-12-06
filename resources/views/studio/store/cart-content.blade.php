@if (! $quote['items'])
    <section class="cart-empty" aria-labelledby="cart-empty-title">
        <div class="cart-empty-copy">
            <h2 id="cart-empty-title">{{ __('store.cart_empty_title') }}</h2>
            <p>{{ __('store.cart_empty_description') }}</p>
            <div class="cart-empty-actions">
                <a class="button button-primary" href="{{ route($locale.'.catalog') }}" data-cart-browse>
                    {{ __('store.add_collection') }} <span class="navigation-arrow" aria-hidden="true"></span>
                </a>
                <a class="button button-outline" href="{{ route($locale.'.guides') }}">{{ __('studio.guides') }}</a>
            </div>
        </div>
        <figure class="cart-empty-art">
            <img src="{{ asset('zagh/compare.webp') }}" width="1254" height="627" alt="{{ __('studio.comparison_alt') }}">
            <figcaption>{{ __('studio.closeup') }}</figcaption>
        </figure>
    </section>
@else
    @php($quantity = array_sum(array_column($quote['items'], 'quantity')))
    <div class="store-columns store-cart-columns cart-review">
        <section class="cart-review-items" aria-labelledby="cart-items-title">
            <header class="cart-review-heading">
                <h2 id="cart-items-title">{{ __('store.cart_items') }}</h2>
                <span>{{ trans_choice('store.cart_preview_count', $quantity, ['count' => \Illuminate\Support\Number::format($quantity, locale: $locale)]) }}</span>
            </header>
            <ul class="store-line-items" role="list">
                @foreach ($quote['items'] as $item)
                    @php($collection = $item['collection'])
                    <li>
                        @include('studio.store.cart-item', ['cartPageItem' => true])
                        @include('studio.store.cart-quantity')
                        @unless ($item['available'])
                            <p class="store-item-error">{{ __('store.item_unavailable') }}</p>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </section>
        <aside class="store-card store-summary cart-order-summary" aria-label="{{ __('store.order_summary') }}">
            <h2>{{ __('store.order_summary') }}</h2>
            @include('studio.store.totals', ['subtotal' => $quote['subtotal'], 'total' => $quote['subtotal'] + $shipping])
            @if (! $acceptingOrders)
                <p>{{ __('store.unavailable') }}</p>
                <a class="text-link" href="{{ route($locale.'.store.support') }}">{{ __('store.contact') }}</a>
            @elseif ($quote['available'])
                <p class="cart-summary-payment">{{ __('store.payment_method') }} <strong>{{ __($practice ? 'store.practice_payment' : 'store.card_transfer') }}</strong></p>
                <a class="button button-primary" href="{{ route($locale.'.store.checkout') }}">
                    {{ __('store.proceed_checkout') }} <span class="navigation-arrow" aria-hidden="true"></span>
                </a>
            @else
                <p>{{ __('store.cart_fix_items') }}</p>
            @endif
            <a class="cart-summary-help" href="{{ route($locale.'.shopping-help') }}">{{ __('store.help.title') }}</a>
        </aside>
    </div>
@endif
