<div class="store-buy">
    @if (! $collection->isForSale())
        <span class="store-offer-note">{{ __('store.collection_not_for_sale') }}</span>
    @else
        <strong>{{ \Illuminate\Support\Number::format($collection->price_toman, locale: $locale) }} {{ __('store.toman') }}</strong>
        @if ($collection->stock === 0)
            <span class="store-status">{{ __('store.sold_out') }}</span>
        @else
            <div class="store-offer-actions">
                <a class="button {{ $buyNow ? 'button-primary' : 'button-paper' }}" href="{{ route($locale.'.store.cart.confirm', $collection->id) }}"
                    aria-label="{{ __('store.cart_add_collection', ['collection' => $collection->text('name')]) }}" rel="nofollow" data-cart-action>{{ __('store.cart_add') }}</a>
                @if ($buyNow)
                    <a class="button button-outline" href="{{ route($locale.'.store.cart.confirm', ['collection' => $collection->id, 'next' => 'checkout']) }}"
                        rel="nofollow" data-cart-action>{{ __('store.buy_now') }}</a>
                @endif
            </div>
        @endif
    @endif
</div>
