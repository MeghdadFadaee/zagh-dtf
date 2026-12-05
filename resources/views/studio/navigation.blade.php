@php
    $currentRequest = request();
    $onCatalog = $currentRequest->routeIs($locale.'.catalog', $locale.'.collection', $locale.'.design');
    $onGuide = $currentRequest->routeIs($locale.'.guides');
    $onShoppingHelp = $currentRequest->routeIs($locale.'.shopping-help');
    $customerSignedIn = $currentRequest->routeIs($locale.'.store.*') && auth('customer')->check();
    $onAccount = $currentRequest->routeIs($locale.'.store.account', $locale.'.store.orders', $locale.'.store.order', $locale.'.store.profile.edit');
    $onSupport = $currentRequest->routeIs($locale.'.store.support')
        || ($currentRequest->routeIs($locale.'.store.login') && $currentRequest->query('next') === 'support');
    $guideUrl = route($locale.'.guides');
@endphp

<header class="site-header" data-site-navigation>
    <div class="shell masthead">
        <a class="zagh-wordmark" href="{{ route($locale.'.home') }}" aria-label="{{ __('studio.brand') }} · {{ __('studio.home') }}"
           @if ($currentRequest->routeIs($locale.'.home')) aria-current="page" @endif>
            <img src="{{ asset('zagh/favicon.png') }}" alt="" width="42" height="42">
            <span>{{ __('studio.brand') }}</span>
        </a>

        <button type="button" class="navigation-toggle" aria-label="{{ __('studio.navigation.menu') }}" aria-expanded="false" aria-controls="studio-navigation" data-navigation-toggle hidden>
            <span class="navigation-toggle-icon" aria-hidden="true"></span>
            <span class="navigation-toggle-label">{{ __('studio.navigation.menu') }}</span>
        </button>

        <nav class="studio-navigation" id="studio-navigation" aria-label="{{ __('studio.navigation.main') }}">
            <details class="navigation-section" name="studio-navigation-sections" @if ($onCatalog) data-current-section @endif>
                <summary>{{ __('studio.catalog') }}<span class="navigation-chevron" aria-hidden="true"></span></summary>
                <div class="navigation-panel">
                    <div class="navigation-index">
                        <a class="navigation-lead" href="{{ route($locale.'.catalog') }}"
                           @if ($currentRequest->routeIs($locale.'.catalog')) aria-current="page" @endif>
                            {{ __('studio.navigation.all_collections') }}
                            <span class="navigation-arrow" aria-hidden="true"></span>
                        </a>
                        @if ($navigationCollections->isNotEmpty())
                            <p class="navigation-caption">{{ __('studio.navigation.collection_picks') }}</p>
                            <ul class="navigation-collection-links" role="list">
                                @foreach ($navigationCollections as $navigationCollection)
                                    @php($navigationSlug = $navigationCollection->text('slug', $locale))
                                    <li>
                                        <a href="{{ route($locale.'.collection', $navigationSlug) }}"
                                           @if ($currentRequest->routeIs($locale.'.collection') && $currentRequest->route('slug') === $navigationSlug) aria-current="page" @endif>
                                            {{ $navigationCollection->text('name', $locale) }}
                                            <span class="navigation-arrow" aria-hidden="true"></span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    @if ($navigationRaven)
                        @php($ravenSlug = $navigationRaven->text('slug', $locale))
                        <a class="navigation-feature" href="{{ route($locale.'.design', $ravenSlug) }}"
                           @if ($currentRequest->routeIs($locale.'.design') && $currentRequest->route('slug') === $ravenSlug) aria-current="page" @endif>
                            <img src="{{ asset('zagh/compare.webp') }}" width="1254" height="627" alt="" loading="lazy">
                            <span><strong>{{ __('studio.navigation.fitting_room') }}</strong><small>{{ __('studio.navigation.fitting_room_note') }}</small></span>
                            <span class="navigation-arrow" aria-hidden="true"></span>
                        </a>
                    @endif
                </div>
            </details>

            <details class="navigation-section" name="studio-navigation-sections" @if ($onGuide) data-current-section @endif>
                <summary>{{ __('studio.guides') }}<span class="navigation-chevron" aria-hidden="true"></span></summary>
                <div class="navigation-panel">
                    <ul class="navigation-guide-links" role="list">
                        @foreach (['apply', 'care', 'questions'] as $guideSection)
                            <li>
                                <a class="navigation-lead" href="{{ $guideUrl }}#{{ $guideSection }}">
                                    {{ __("guide.$guideSection") }}
                                    <span class="navigation-arrow" aria-hidden="true"></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a class="navigation-feature" href="{{ $guideUrl }}" @if ($onGuide) aria-current="page" @endif>
                        <img src="{{ asset('zagh/guide-workbench.webp') }}" width="1200" height="800" alt="" loading="lazy">
                        <span><strong>{{ __('studio.guide_link') }}</strong><small>{{ __('studio.navigation.guide_note') }}</small></span>
                        <span class="navigation-arrow" aria-hidden="true"></span>
                    </a>
                </div>
            </details>

            <details class="navigation-section" name="studio-navigation-sections" @if ($onShoppingHelp || $onSupport || $currentRequest->routeIs($locale.'.store.login')) data-current-section @endif>
                <summary>{{ __('studio.navigation.help') }}<span class="navigation-chevron" aria-hidden="true"></span></summary>
                <div class="navigation-panel">
                    <div class="navigation-help-links">
                        <a class="navigation-lead" href="{{ route($locale.'.shopping-help') }}" @if ($onShoppingHelp) aria-current="page" @endif>
                            <span>{{ __('store.help.title') }}<small>{{ __('studio.navigation.shopping_note') }}</small></span>
                            <span class="navigation-arrow" aria-hidden="true"></span>
                        </a>
                        <a class="navigation-lead" href="{{ route($locale.'.store.orders') }}">
                            {{ __('store.orders') }}
                            <span class="navigation-arrow" aria-hidden="true"></span>
                        </a>
                        <a class="navigation-lead" href="{{ route($locale.'.store.support') }}"
                           @if ($onSupport) aria-current="{{ $currentRequest->routeIs($locale.'.store.login') ? 'page' : 'location' }}" @endif>
                            <span>{{ __('store.contact') }}<small>{{ __('studio.navigation.contact_note') }}</small></span>
                            <span class="navigation-arrow" aria-hidden="true"></span>
                        </a>
                    </div>
                    <a class="navigation-feature navigation-account" href="{{ route($locale.'.store.account') }}"
                       @if ($onAccount && ! $onSupport) aria-current="{{ $currentRequest->routeIs($locale.'.store.account') ? 'page' : 'location' }}" @endif>
                        @include('studio.navigation-icon', ['icon' => 'account'])
                        <span><strong>{{ __('store.account') }}</strong><small>{{ __('studio.navigation.account_note') }}</small></span>
                        <span class="navigation-arrow" aria-hidden="true"></span>
                    </a>
                </div>
            </details>
        </nav>

        <div class="masthead-tools">
            @if ($customerSignedIn)
                <details class="customer-menu" name="studio-navigation-sections" data-customer-menu @if ($onAccount || $onSupport) data-current-section @endif>
                    <summary aria-label="{{ __('store.account') }}">
                        @include('studio.navigation-icon', ['icon' => 'account'])
                        <span class="customer-menu-label">{{ __('store.account') }}</span>
                        <span class="navigation-chevron" aria-hidden="true"></span>
                    </summary>
                    <div class="customer-menu-panel">
                        <nav aria-label="{{ __('store.customer_area.navigation') }}">
                            @include('studio.store.customer-links')
                        </nav>
                        @include('studio.store.sign-out')
                    </div>
                </details>
            @else
                <a class="navigation-account-shortcut" href="{{ route($locale.'.store.account') }}" aria-label="{{ __('store.account') }}">
                    @include('studio.navigation-icon', ['icon' => 'account'])
                    <span>{{ __('store.account') }}</span>
                </a>
            @endif
            <a class="store-cart-link" href="{{ route($locale.'.store.cart') }}" aria-label="{{ __('store.cart') }}" data-cart-fallback
               @if ($currentRequest->routeIs($locale.'.store.cart')) aria-current="page" @endif>
                @include('studio.navigation-icon', ['icon' => 'cart'])
                <span class="store-cart-label">{{ __('store.cart_short') }}</span>
            </a>
            <details class="cart-menu" name="studio-navigation-sections" data-cart-menu
                     data-cart-preview-url="{{ route($locale.'.store.cart.preview', absolute: false) }}"
                     data-cart-preview-loading="{{ __('store.cart_preview_loading') }}"
                     data-cart-preview-error="{{ __('store.cart_preview_error') }}"
                     data-cart-saving="{{ __('store.cart_preview_saving') }}"
                     data-cart-save-error="{{ __('store.cart_preview_save_error') }}"
                     @if ($currentRequest->routeIs($locale.'.store.cart')) data-current-section @endif hidden>
                <summary class="store-cart-link" aria-label="{{ __('store.cart') }}">
                    @include('studio.navigation-icon', ['icon' => 'cart'])
                    <span class="store-cart-label">{{ __('store.cart_short') }}</span>
                    <span class="navigation-chevron" aria-hidden="true"></span>
                </summary>
                <section class="cart-preview-panel" aria-labelledby="cart-preview-title">
                    <header class="cart-preview-heading">
                        @include('studio.navigation-icon', ['icon' => 'cart'])
                        <h2 id="cart-preview-title">{{ __('store.cart') }}</h2>
                        <button class="cart-preview-close" type="button" aria-label="{{ __('store.cart_preview_close') }}" data-cart-close>
                            <span aria-hidden="true">×</span>
                        </button>
                    </header>
                    <p class="cart-preview-status" role="status" data-cart-preview-status></p>
                    <div class="cart-preview-content" data-cart-preview-content></div>
                    <footer class="cart-preview-footer">
                        <a class="button button-outline" href="{{ route($locale.'.store.cart') }}">{{ __('store.cart_view') }}<span class="navigation-arrow" aria-hidden="true"></span></a>
                    </footer>
                </section>
            </details>
            <a class="navigation-language language" lang="{{ $alternateLocale }}" hreflang="{{ $alternateLocale }}" href="{{ $languageSwitchUrl }}"
               aria-label="{{ __('studio.language') }}" title="{{ __('studio.language') }}">
                @include('studio.navigation-icon', ['icon' => 'language'])
            </a>
        </div>
    </div>
</header>
