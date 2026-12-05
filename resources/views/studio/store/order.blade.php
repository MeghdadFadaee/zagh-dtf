@extends('studio.store.layout', ['title' => __('store.order', ['number' => '#'.substr($order->number, -8)])])
@section('store-header')
    <div class="store-actions">
        <a class="text-link" href="{{ route(app()->getLocale().'.store.account') }}">{{ __('store.back_orders') }}</a>
        <a class="text-link" href="#support">{{ __('store.support_order') }}</a>
    </div>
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
                <section id="payment" class="store-card store-payment">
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
                            <button type="button" class="button button-outline" data-copy-card="{{ $payment->instructions['card_number'] }}" data-copied="{{ __('store.card_copied') }}" hidden>{{ __('store.copy_card') }}</button>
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
            <section id="support" class="store-card">
                <h2>{{ __('store.support_order') }}</h2>
                @include('studio.store.conversation', ['messageUrl' => route($locale.'.store.order.message', $order)])
            </section>
            @if ($canPay || $order->status === \App\Models\OrderStatus::CustomizationReview)
                <form method="post" action="{{ route($locale.'.store.cancel', $order) }}">
                    @csrf
                    <button class="button button-outline">{{ __('store.cancel') }}</button>
                </form>
            @endif
        </div>
        <div class="store-stack">
            <section class="store-card">
                <p><span class="store-status">{{ $order->status->label() }}</span></p>
                <ul class="store-line-items">
                    @foreach ($order->items as $item)
                        <li><div class="store-order-row">
                            <strong>{{ $item->{'name_'.$locale} }}</strong>
                            <span>{{ \Illuminate\Support\Number::format($item->quantity, locale: $locale) }} × {{ \Illuminate\Support\Number::format($item->unit_price_toman, locale: $locale) }} {{ __('store.toman') }}</span>
                        </div></li>
                    @endforeach
                </ul>
                @include('studio.store.totals', ['subtotal' => $order->subtotal_toman, 'shipping' => $order->shipping_toman, 'customizationPrice' => $order->customization_toman, 'total' => $order->total_toman])
                @if ($order->tracking_code)
                    <p class="store-divider"><strong>{{ __('store.tracking') }}</strong> <bdi dir="ltr">{{ $order->tracking_code }}</bdi></p>
                @endif
                <p class="store-divider"><strong>{{ __('store.delivery') }}</strong><br>
                    {{ implode('، ', [$address['recipient'], $address['province'], $address['city'], $address['street']]) }} · <bdi dir="ltr">{{ $address['postal_code'] }}</bdi>
                </p>
                @if (filled($order->customization))
                    <p class="store-divider"><strong>{{ __('store.customization') }}</strong></p>
                    <p class="store-text">{{ $order->customization }}</p>
                @endif
            </section>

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
        </div>

    </div>
@endsection
