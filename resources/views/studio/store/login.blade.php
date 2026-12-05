@extends('studio.store.layout', ['title' => __('store.sign_in')])
@section('store-content')
    <div class="store-card store-narrow">
        @if ($destination === 'support')
            <p>{{ __('store.support_description') }}</p>
        @endif
        @include('studio.store.otp')
    </div>
@endsection
