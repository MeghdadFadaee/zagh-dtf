@extends('studio.store.customer-layout', ['title' => __('store.order', ['number' => '#'.substr($order->number, -8)])])
@section('store-masthead')
    <header class="customer-order-heading">
        <a class="text-link" href="{{ route(app()->getLocale().'.store.orders') }}">{{ __('store.back_orders') }}</a>
        <div class="customer-order-heading-row">
            <h1>{{ __('store.customer_area.order_reference') }} <bdi dir="ltr">#{{ substr($order->number, -8) }}</bdi></h1>
            <span class="store-status customer-order-status" data-status="{{ $order->status->value }}">{{ $order->status->label() }}</span>
        </div>
        <div class="store-actions">
            @if ($order->tracking_code)
                <a class="button button-outline" href="#shipment">{{ __('store.customer_area.track_shipment') }}</a>
            @endif
            <a class="button button-outline" href="#support">{{ __('store.support_order') }}</a>
        </div>
    </header>
@endsection
@section('store-content')
    @php
        $locale = app()->getLocale();
        $payment = $order->payment;
        $practice = (bool) ($payment->instructions['demo'] ?? false);
        $canPay = $order->status->acceptsReceipt() && $order->payment_expires_at?->isFuture();
        $address = $order->shipping_address;
    @endphp
    <div class="store-columns">
        <div class="store-stack">
            @if ($canPay && $payment->method === \App\Models\OrderPayment::CARD_TRANSFER)
                <section id="payment" class="store-card store-payment" tabindex="-1">
                    <h2>{{ __($practice ? 'store.practice_payment' : 'store.payment') }}</h2>
                    <p>{{ __($practice ? 'store.demo_receipt' : 'store.payment_hint') }}</p>
                    <p class="store-payable"><strong>{{ __($practice ? 'store.total' : 'store.amount_to_pay') }}</strong>
                        <span>{{ \Illuminate\Support\Number::format($order->total_toman, locale: $locale) }} {{ __('store.toman') }}</span>
                    </p>
                    @unless ($practice)
                    <dl class="store-card-number">
                        <dt>{{ __('store.card_number') }}</dt>
                        <dd class="store-copy-card">
                            <bdi dir="ltr">{{ implode(' ', str_split($payment->instructions['card_number'], 4)) }}</bdi>
                            <button type="button" class="button button-outline" data-copy-value="{{ $payment->instructions['card_number'] }}" data-copied="{{ __('store.card_copied') }}" hidden>{{ __('store.copy_card') }}</button>
                            <span class="store-clipboard-status" role="status"></span>
                        </dd>
                        <dt>{{ __('store.cardholder') }}</dt>
                        <dd>{{ $payment->instructions['cardholder'] }}</dd>
                    </dl>
                    @endunless
                    <p>{{ __('store.payment_deadline', ['date' => $order->payment_expires_at->timezone('Asia/Tehran')->format('Y/m/d H:i')]) }}</p>
                    <form class="store-form" method="post" action="{{ route($locale.'.store.receipt', $order) }}" enctype="multipart/form-data">
                        @csrf
                        <p>{{ __('store.receipt_hint') }}</p>
                        <label>{{ __('store.attributes.receipt_text') }}
                            <textarea name="receipt_text" maxlength="1000" rows="2"></textarea>
                        </label>
                        <label>{{ __('store.attributes.receipt_image') }}
                            <input name="receipt_image" type="file" accept="image/jpeg,image/png,image/webp">
                        </label>
                        <button class="button button-primary">{{ __($order->status === \App\Models\OrderStatus::ReceiptRejected ? 'store.replace_receipt' : 'store.receipt_send') }}</button>
                    </form>
                </section>
            @endif
            @if ($payment->submitted_at)
                <section class="store-card">
                    <h2>{{ __('store.receipt') }}</h2>
                    @if ($payment->receipt_text)<p class="store-text">{{ $payment->receipt_text }}</p>@endif
                    @if ($payment->receipt_image)<a class="text-link" href="{{ route($locale.'.store.receipt.image', $order) }}">{{ __('store.receipt_download') }}</a>@endif
                </section>
            @endif
            <section class="store-card">
                <h2>{{ __('store.order_summary') }}</h2>
                <ul class="store-line-items">
                    @foreach ($order->items as $item)
                        <li><div class="store-order-row">
                            <strong>{{ $item->{'name_'.$locale} }}</strong>
                            <span>{{ \Illuminate\Support\Number::format($item->quantity, locale: $locale) }} × {{ \Illuminate\Support\Number::format($item->unit_price_toman, locale: $locale) }} {{ __('store.toman') }}</span>
                        </div></li>
                    @endforeach
                </ul>
                @include('studio.store.totals', ['subtotal' => $order->subtotal_toman, 'shipping' => $order->shipping_toman, 'customizationPrice' => $order->customization_toman, 'total' => $order->total_toman])
                @if (filled($order->customization))
                    <p class="store-divider"><strong>{{ __('store.customization') }}</strong></p>
                    <p class="store-text">{{ $order->customization }}</p>
                @endif
            </section>
            @if ($canPay || $order->status === \App\Models\OrderStatus::CustomizationReview)
                <form method="post" action="{{ route($locale.'.store.cancel', $order) }}">
                    @csrf
                    <button class="button button-outline">{{ __('store.cancel') }}</button>
                </form>
            @endif
        </div>
        <div class="store-stack">
            <section id="shipment" class="store-card customer-shipment" tabindex="-1">
                <h2>{{ __('store.delivery') }}</h2>
                @if ($order->tracking_code)
                    <div class="customer-tracking">
                        <strong>{{ __('store.tracking') }}</strong>
                        <div class="store-copy-card">
                            <bdi dir="ltr">{{ $order->tracking_code }}</bdi>
                            <button type="button" class="button button-outline" data-copy-value="{{ $order->tracking_code }}" data-copied="{{ __('store.card_copied') }}" hidden>{{ __('store.customer_area.copy_tracking') }}</button>
                            <span class="store-clipboard-status" role="status"></span>
                        </div>
                    </div>
                @endif
                <p>{{ implode($locale === 'fa' ? '، ' : ', ', [$address['recipient'], $address['province'], $address['city'], $address['street']]) }} · <bdi dir="ltr">{{ $address['postal_code'] }}</bdi></p>
            </section>

            @if ($order->events->isNotEmpty())
                <section class="store-card">
                    <h2>{{ __('store.timeline') }}</h2>
                    <ol class="store-timeline">
                        @foreach ($order->events->reverse() as $event)
                            <li>
                                <strong>{{ $event->status->label() }}</strong>
                                <time datetime="{{ $event->created_at->toAtomString() }}">{{ $event->created_at->timezone('Asia/Tehran')->format('Y/m/d H:i') }}</time>
                                @if ($event->note)<p class="store-text">{{ $event->note }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>
    </div>

    <section id="support" class="support-thread customer-order-thread" aria-labelledby="order-conversation-title" tabindex="-1">
        <header class="support-thread-header">
            <img src="{{ asset('zagh/raven-favicon.png') }}" width="42" height="42" alt="">
            <h2 id="order-conversation-title">{{ __('store.support_order') }}</h2>
            <a class="text-link" href="{{ route($locale.'.store.support') }}">{{ __('store.customer_area.conversations') }}</a>
        </header>
        @include('studio.store.conversation', ['messageUrl' => route($locale.'.store.order.message', $order)])
    </section>
@endsection
