@php($accountLocale = app()->getLocale())
@foreach ([
    'account' => ['overview', 'store.customer_area.overview'],
    'orders' => ['orders', 'store.orders'],
    'support' => ['support', 'store.support'],
    'profile.edit' => ['account', 'store.customer_area.profile'],
] as $accountSection => [$accountIcon, $accountLabel])
    <a href="{{ route($accountLocale.'.store.'.$accountSection) }}"
        @if (request()->routeIs($accountLocale.'.store.'.$accountSection)) aria-current="page"
        @elseif ($accountSection === 'orders' && request()->routeIs($accountLocale.'.store.order')) aria-current="location"
        @endif>
        @include('studio.navigation-icon', ['icon' => $accountIcon])
        <span>{{ __($accountLabel) }}</span>
    </a>
@endforeach
