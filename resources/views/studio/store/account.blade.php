@extends('studio.store.layout', ['title' => __('store.account')])
@section('store-header')
    <div class="store-actions">
        <a class="text-link" href="{{ route(app()->getLocale().'.store.support') }}">{{ __('store.contact') }}</a>
        <form method="post" action="{{ route(app()->getLocale().'.store.logout') }}">
            @csrf
            <button type="submit" class="text-link store-link-button">{{ __('store.sign_out') }}</button>
        </form>
    </div>
@endsection
@section('store-content')
    @php($locale = app()->getLocale())
    <div class="store-columns">
        <section class="store-card">
            <h2>{{ __('store.orders') }}</h2>
            @forelse ($orders as $order)
                <a class="store-order-row" href="{{ route($locale.'.store.order', $order) }}">
                    <span><strong>{{ __('store.order', ['number' => '#'.substr($order->number, -8)]) }}</strong><br>
                        <small>{{ \Illuminate\Support\Number::format($order->total_toman, locale: $locale) }} {{ __('store.toman') }}</small></span>
                    @if ($order->status->acceptsReceipt() && $order->payment_expires_at?->isFuture())
                        <span class="store-status">{{ __('store.payment') }}</span>
                    @else
                        <span class="store-status">{{ $order->status->label() }}</span>
                    @endif
                </a>
            @empty
                <p>{{ __('store.no_orders') }}</p>
                <a class="button button-outline" href="{{ route($locale.'.catalog') }}">{{ __('store.add_collection') }}</a>
            @endforelse
            @if ($orders->hasPages())
                <nav class="store-actions" aria-label="{{ __('store.orders') }}">
                    @if ($orders->previousPageUrl())<a class="text-link" href="{{ $orders->previousPageUrl() }}">{{ __('pagination.previous') }}</a>@endif
                    @if ($orders->nextPageUrl())<a class="text-link" href="{{ $orders->nextPageUrl() }}">{{ __('pagination.next') }}</a>@endif
                </nav>
            @endif
        </section>

        <section class="store-card">
            <h2>{{ __('store.profile') }}</h2>
            <p>{{ __('store.attributes.phone') }} <bdi dir="ltr">{{ $customer->phone }}</bdi></p>
            <form class="store-form" method="post" action="{{ route($locale.'.store.profile') }}">
                @csrf
                @method('PUT')
                <label>{{ __('store.attributes.name') }}
                    <input type="text" name="name" autocomplete="name" value="{{ old('name', $customer->name) }}" maxlength="120">
                </label>
                @include('studio.store.address-fields', ['address' => $customer->address, 'required' => false])
                <div class="store-actions">
                    <button class="button button-primary">{{ __('store.save_profile') }}</button>
                    @if ($customer->address)
                        <button class="text-link store-link-button" name="clear_address" value="1" formnovalidate>{{ __('store.clear_address') }}</button>
                    @endif
                </div>
            </form>
        </section>
    </div>
@endsection
