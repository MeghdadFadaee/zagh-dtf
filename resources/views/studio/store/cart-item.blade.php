<div class="store-item">
    @if ($collection->cover)
        <img src="{{ $collection->coverUrl() }}" width="62" height="62" alt="">
    @elseif ($cartPageItem ?? false)
        <span class="cart-item-placeholder">@include('studio.navigation-icon', ['icon' => 'orders'])</span>
    @endif
    <div>
        <a class="text-link" href="{{ route($locale.'.collection', $collection->text('slug')) }}">{{ $collection->text('name') }}</a>
        @if (! $collection->isForSale())
            <span>{{ __('store.collection_not_for_sale') }}</span>
        @elseif (! ($previewItem ?? false))
            <span>{{ \Illuminate\Support\Number::format($collection->price_toman, locale: $locale) }} {{ __('store.toman') }} × {{ \Illuminate\Support\Number::format($item['quantity'], locale: $locale) }}</span>
        @endif
    </div>
    @if ($collection->isForSale())
        <strong class="store-item-total">{{ \Illuminate\Support\Number::format($item['quantity'] * $collection->price_toman, locale: $locale) }} {{ __('store.toman') }}</strong>
    @endif
</div>
