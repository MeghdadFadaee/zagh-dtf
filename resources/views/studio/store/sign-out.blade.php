<form method="post" action="{{ route(app()->getLocale().'.store.logout') }}">
    @csrf
    <button type="submit" class="customer-sign-out">
        @include('studio.navigation-icon', ['icon' => 'sign-out'])
        {{ __('store.sign_out') }}
    </button>
</form>
