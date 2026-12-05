<div class="store-fields">
    @foreach (['recipient' => 'shipping name', 'province' => 'shipping address-level1', 'city' => 'shipping address-level2', 'postal_code' => 'shipping postal-code'] as $field => $autocomplete)
        <label for="store-address-{{ $field }}">{{ __('store.attributes.address.'.$field) }}
            <input name="address[{{ $field }}]" id="store-address-{{ $field }}" autocomplete="{{ $autocomplete }}"
                value="{{ old('address.'.$field, $address[$field] ?? '') }}" maxlength="{{ $field === 'postal_code' ? 10 : 120 }}"
                @if ($field === 'postal_code') dir="ltr" inputmode="numeric" @endif @required($required ?? true)>
        </label>
    @endforeach
    <label class="store-wide" for="store-address-street">{{ __('store.attributes.address.street') }}
        <textarea name="address[street]" id="store-address-street" autocomplete="shipping street-address" maxlength="600" rows="2" @required($required ?? true)>{{ old('address.street', $address['street'] ?? '') }}</textarea>
    </label>
</div>
