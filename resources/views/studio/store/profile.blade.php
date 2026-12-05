@extends('studio.store.customer-layout', ['title' => __('store.profile')])

@section('store-content')
    <div class="customer-profile">
        <aside class="customer-identity">
            @include('studio.navigation-icon', ['icon' => 'account'])
            <h2>{{ __('store.customer_area.verified_mobile') }}</h2>
            <bdi dir="ltr">{{ $customer->phone }}</bdi>
            @include('studio.store.sign-out')
        </aside>

        <form class="store-card store-form customer-profile-form" method="post" action="{{ route(app()->getLocale().'.store.profile') }}">
            @csrf
            @method('PUT')
            <fieldset>
                <legend>{{ __('store.customer_area.identity') }}</legend>
                <label>{{ __('store.attributes.name') }}
                    <input type="text" name="name" autocomplete="name" value="{{ old('name', $customer->name) }}" maxlength="120">
                </label>
            </fieldset>
            <fieldset>
                <legend>{{ __('store.customer_area.saved_address') }}</legend>
                <p>{{ __('store.customer_area.address_note') }}</p>
                @include('studio.store.address-fields', ['address' => $customer->address, 'required' => false])
            </fieldset>
            <div class="store-actions">
                <button class="button button-primary">{{ __('store.save_profile') }}</button>
                @if ($customer->address)
                    <button class="text-link store-link-button" name="clear_address" value="1" formnovalidate>{{ __('store.clear_address') }}</button>
                @endif
            </div>
        </form>
    </div>
@endsection
