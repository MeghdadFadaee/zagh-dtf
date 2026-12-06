@extends('studio.store.layout', ['title' => __('store.cart')])

@section('store-page-class', 'store-cart-page')

@section('store-masthead')
    <header class="store-heading store-cart-heading">
        <div>
            <span class="store-page-icon">@include('studio.navigation-icon', ['icon' => 'cart'])</span>
            <h1>{{ __('store.cart') }}</h1>
        </div>
        <a class="button button-outline" href="{{ route(app()->getLocale().'.catalog') }}" data-cart-page-continue @if (! $quote['items']) hidden @endif>
            {{ __('store.continue_shopping') }} <span class="navigation-arrow" aria-hidden="true"></span>
        </a>
    </header>
@endsection

@section('store-content')
    <div data-cart-page-content>
        @include('studio.store.cart-content')
    </div>
@endsection
