@extends('studio.store.customer-layout', ['title' => __('store.orders')])

@section('store-header')
    <p class="customer-intro">{{ __('store.customer_area.orders_description') }}</p>
@endsection

@section('store-content')
    @php($locale = app()->getLocale())
    @if ($orders->isNotEmpty())
        <ul class="customer-order-list" role="list">
            @foreach ($orders as $order)
                <li>@include('studio.store.order-card')</li>
            @endforeach
        </ul>
    @elseif ($orders->total() === 0)
        <div class="store-card customer-empty">
            @include('studio.navigation-icon', ['icon' => 'orders'])
            <p>{{ __('store.no_orders') }}</p>
            <a class="button button-primary" href="{{ route($locale.'.catalog') }}">{{ __('store.add_collection') }}</a>
        </div>
    @else
        <a class="button button-outline" href="{{ route($locale.'.store.orders') }}">{{ __('store.customer_area.all_orders') }}</a>
    @endif
    @if ($orders->hasPages() && $orders->isNotEmpty())
        <nav class="customer-pagination" aria-label="{{ __('store.orders') }}">
            @if ($orders->previousPageUrl())<a class="button button-outline" href="{{ $orders->previousPageUrl() }}">{{ __('store.customer_area.previous_page') }}</a>@endif
            @if ($orders->nextPageUrl())<a class="button button-outline" href="{{ $orders->nextPageUrl() }}">{{ __('store.customer_area.next_page') }}</a>@endif
        </nav>
    @endif
@endsection
