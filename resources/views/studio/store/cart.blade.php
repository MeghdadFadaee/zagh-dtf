@extends('studio.store.layout', ['title' => __('store.cart')])
@section('store-header')
    @if ($quote['items'])
        <a class="text-link" href="{{ route(app()->getLocale().'.catalog') }}">{{ __('store.continue_shopping') }}</a>
    @endif
@endsection
@section('store-content')
    @php($locale = app()->getLocale())
    @if (! $quote['items'])
        <div class="store-card store-narrow">
            <h2>{{ __('store.cart_empty_title') }}</h2>
            <p>{{ __('store.empty_cart') }}</p>
            <a class="button button-primary" href="{{ route($locale.'.catalog') }}">{{ __('store.add_collection') }}</a>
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
                            <form class="store-quantity" action="{{ route($locale.'.store.cart.update', $collection->id) }}" method="post">
                                @csrf
                                @method('PATCH')
                                <label>
                                    <span>{{ __('store.quantity') }}</span>
                                    <input type="number" dir="ltr" name="quantity" min="1" max="{{ \App\Support\CheckoutCart::MAX_QUANTITY }}"
                                        value="{{ $item['quantity'] }}" aria-label="{{ __('store.cart_quantity_for', ['collection' => $collection->text('name')]) }}" required>
                                </label>
                                <button class="button button-outline">{{ __('store.update') }}</button>
                                <button class="text-link store-link-button" name="remove" value="1" formnovalidate>{{ __('store.remove') }}</button>
                            </form>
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
                    <a class="text-link" href="{{ route($locale.'.store.login', ['next' => 'support']) }}">{{ __('store.contact') }}</a>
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
@endsection
