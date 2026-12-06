@if (\App\Support\StoreSettings::demoMode())
    <p class="store-demo-message">{{ __('store.demo_notice') }}</p>
@endif
@if (session('store_status') || request()->routeIs('*.store.cart'))
    <p class="store-notice" role="status" @if (request()->routeIs('*.store.cart')) data-cart-page-status @endif @if (! session('store_status')) hidden @endif>{{ session('store_status') }}</p>
@endif
@if ($errors->any())
    <div class="store-notice is-error" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
