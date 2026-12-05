@extends('studio.store.layout')

@section('store-page-class', 'customer-page')

@section('store-navigation')
    <nav class="customer-tabs" aria-label="{{ __('store.customer_area.navigation') }}">
        @include('studio.store.customer-links')
    </nav>
@endsection
