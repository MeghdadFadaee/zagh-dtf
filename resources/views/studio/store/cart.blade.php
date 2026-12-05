@extends('studio.store.layout', ['title' => __('store.cart')])

@section('store-header')
    <a class="text-link" href="{{ route(app()->getLocale().'.catalog') }}" data-cart-page-continue @if (! $quote['items']) hidden @endif>{{ __('store.continue_shopping') }}</a>
@endsection

@section('store-content')
    <div data-cart-page-content>
        @include('studio.store.cart-content')
    </div>
@endsection
