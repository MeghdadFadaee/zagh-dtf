@php
    $itemName = ['collection' => $collection->text('name')];
    $quantityLimit = min(\App\Support\CheckoutCart::MAX_QUANTITY, $collection->stock ?? \App\Support\CheckoutCart::MAX_QUANTITY);
@endphp
<form class="cart-stepper" action="{{ route($locale.'.store.cart.update', $collection->id) }}" method="post" data-cart-item-form>
    @csrf
    @method('PATCH')
    <input type="hidden" name="current_quantity" value="{{ $item['quantity'] }}">
    @if ($item['quantity'] > 1)
        <button type="submit" class="cart-stepper-control cart-stepper-decrease" name="step" value="decrease" data-cart-change="decrease"
                aria-label="{{ __('store.cart_decrease', $itemName) }}">
            @include('studio.navigation-icon', ['icon' => 'minus'])
        </button>
    @else
        <details class="cart-removal">
            <summary class="cart-stepper-control" data-cart-change="decrease" aria-label="{{ __('store.cart_remove_item', $itemName) }}">
                @include('studio.navigation-icon', ['icon' => 'trash'])
            </summary>
            <div class="cart-removal-prompt">
                <p>{{ __('store.cart_confirm_remove') }}</p>
                <div class="cart-removal-actions">
                    <button class="button button-outline" type="button" data-cart-keep>{{ __('store.cart_keep_item') }}</button>
                    <button class="button button-primary" type="submit" name="remove" value="1">{{ __('store.remove') }}</button>
                </div>
            </div>
        </details>
    @endif
    <output class="cart-stepper-value" aria-label="{{ __('store.cart_quantity_for', $itemName) }}">{{ \Illuminate\Support\Number::format($item['quantity'], locale: $locale) }}</output>
    <button type="submit" class="cart-stepper-control cart-stepper-increase" name="step" value="increase" data-cart-change="increase"
            aria-label="{{ __('store.cart_increase', $itemName) }}" @disabled(! $item['available'] || $item['quantity'] >= $quantityLimit)>
        @include('studio.navigation-icon', ['icon' => 'plus'])
    </button>
</form>
