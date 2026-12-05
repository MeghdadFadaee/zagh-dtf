<dl class="store-totals">
    @foreach (['subtotal' => $subtotal, 'shipping' => $shipping, ...(($customizationPrice ?? 0) > 0 ? ['customization_cost' => $customizationPrice] : []), 'total' => $total] as $label => $amount)
        <div>
            <dt>{{ __('store.'.$label) }}</dt>
            <dd>{{ \Illuminate\Support\Number::format($amount, locale: app()->getLocale()) }} {{ __('store.toman') }}</dd>
        </div>
    @endforeach
</dl>
