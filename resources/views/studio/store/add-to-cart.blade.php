@extends('studio.store.layout', ['title' => __($buyNow ? 'store.buy_now' : 'store.cart_add')])
@section('store-content')
    @php($locale = app()->getLocale())
    <div class="store-card store-narrow">
        <h2>{{ $collection->text('name') }}</h2>
        @if (! $collection->isForSale())
            <p>{{ __('store.collection_not_for_sale') }}</p>
        @elseif ($collection->stock === 0)
            <p>{{ __('store.sold_out') }}</p>
        @else
            <p>{{ \Illuminate\Support\Number::format($collection->price_toman, locale: $locale) }} {{ __('store.toman') }}</p>
            <form method="post" action="{{ route($locale.'.store.cart.add', ['collection' => $collection->id, 'next' => $buyNow ? 'checkout' : null]) }}">
                @csrf
                <button class="button button-primary">{{ __($buyNow ? 'store.proceed_checkout' : 'store.cart_add') }}</button>
            </form>
        @endif
        <a class="text-link" href="{{ route($locale.'.collection', $collection->text('slug')) }}">{{ __('store.back_collection') }}</a>
    </div>
@endsection
