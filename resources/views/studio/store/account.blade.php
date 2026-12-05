@extends('studio.store.customer-layout', ['title' => __('store.account')])

@section('store-header')
    <p class="customer-intro">{{ __('store.customer_area.account_description') }}</p>
@endsection

@section('store-content')
    @php($locale = app()->getLocale())
    <div class="customer-overview">
        <section class="customer-latest">
            <div class="customer-section-heading">
                <h2>{{ __('store.customer_area.latest_order') }}</h2>
                <a class="text-link" href="{{ route($locale.'.store.orders') }}">{{ __('store.customer_area.all_orders') }}</a>
            </div>
            @if ($latestOrder)
                @include('studio.store.order-card', ['order' => $latestOrder])
            @else
                <div class="customer-empty">
                    <p>{{ __('store.no_orders') }}</p>
                    <a class="button button-ghost" href="{{ route($locale.'.catalog') }}">{{ __('store.add_collection') }}</a>
                </div>
            @endif
        </section>

        <div class="customer-shortcuts">
            <a class="customer-shortcut" href="{{ route($locale.'.store.support') }}">
                @include('studio.navigation-icon', ['icon' => 'support'])
                <span><strong>{{ __('store.customer_area.support_shortcut') }}</strong><small>{{ __('store.customer_area.support_note') }}</small></span>
                <span class="navigation-arrow" aria-hidden="true"></span>
            </a>
            <a class="customer-shortcut" href="{{ route($locale.'.store.profile.edit') }}">
                @include('studio.navigation-icon', ['icon' => 'account'])
                <span><strong>{{ __('store.profile') }}</strong><small>{{ __('store.customer_area.profile_note') }}</small></span>
                <span class="navigation-arrow" aria-hidden="true"></span>
            </a>
        </div>
    </div>
@endsection
