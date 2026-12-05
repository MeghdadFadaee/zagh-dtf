@extends('studio.store.layout', ['title' => __('store.sign_in')])
@section('store-content')
    <div class="store-card store-narrow">
        @if ($destination === 'support')
            <p>{{ __('store.support_description') }}</p>
        @elseif (in_array($destination, ['orders', 'profile'], true))
            <p>{{ __("store.customer_area.{$destination}_sign_in") }}</p>
        @endif
        @include('studio.store.otp')
    </div>
@endsection
