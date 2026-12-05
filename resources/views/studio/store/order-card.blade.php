@php
    $canPay = $order->status->acceptsReceipt() && $order->payment_expires_at?->isFuture();
    $anchor = $canPay ? '#payment' : ($order->tracking_code ? '#shipment' : '');
@endphp
<a class="customer-order-card" href="{{ route($locale.'.store.order', $order).$anchor }}">
    <span class="customer-order-identity">
        <span class="customer-order-icon">
            @include('studio.navigation-icon', ['icon' => 'orders'])
        </span>
        <span>
            <strong>{{ __('store.customer_area.order_reference') }} <bdi dir="ltr">#{{ substr($order->number, -8) }}</bdi></strong>
            <time datetime="{{ $order->created_at->toAtomString() }}"><bdi dir="ltr">{{ $order->created_at->timezone('Asia/Tehran')->format('Y/m/d') }}</bdi></time>
        </span>
    </span>
    <span class="customer-order-progress">
        <span class="store-status customer-order-status" data-status="{{ $order->status->value }}">{{ $order->status->label() }}</span>
        @if ($order->tracking_code)
            <small>{{ __('store.tracking') }} <bdi dir="ltr">{{ $order->tracking_code }}</bdi></small>
        @endif
    </span>
    <span class="customer-order-end">
        <strong>{{ \Illuminate\Support\Number::format($order->total_toman, locale: $locale) }} {{ __('store.toman') }}</strong>
        <span>
            {{ __($canPay ? 'store.customer_area.payment_details' : ($order->tracking_code ? 'store.customer_area.track_shipment' : 'store.customer_area.order_details')) }}
            <span class="navigation-arrow" aria-hidden="true"></span>
        </span>
    </span>
</a>
