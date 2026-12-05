@if ($quote['items'])
    @php($quantity = array_sum(array_column($quote['items'], 'quantity')))
    <p class="cart-preview-count">{{ trans_choice('store.cart_preview_count', $quantity, ['count' => \Illuminate\Support\Number::format($quantity, locale: $locale)]) }}</p>
    <ul class="cart-preview-items" role="list">
        @foreach ($quote['items'] as $item)
            @php($collection = $item['collection'])
            <li>
                @include('studio.store.cart-item', ['previewItem' => true])
                @include('studio.store.cart-quantity')
                @unless ($item['available'])
                    <p class="store-item-error">{{ __('store.item_unavailable') }}</p>
                @endunless
            </li>
        @endforeach
    </ul>
    <div class="cart-preview-total">
        <p><span>{{ __('store.subtotal') }}</span> <strong>{{ \Illuminate\Support\Number::format($quote['subtotal'], locale: $locale) }} {{ __('store.toman') }}</strong></p>
        @if ($acceptingOrders && $quote['available'])
            <a class="button button-primary" href="{{ route($locale.'.store.checkout') }}">{{ __('store.proceed_checkout') }}</a>
        @endif
    </div>
@else
    <div class="cart-preview-empty">
        @include('studio.navigation-icon', ['icon' => 'cart'])
        <strong>{{ __('store.cart_empty_title') }}</strong>
        <a class="text-link" href="{{ route($locale.'.catalog') }}" data-cart-browse>{{ __('store.add_collection') }}</a>
    </div>
@endif
