<nav class="studio-breadcrumbs" aria-label="{{ __('studio.navigation.breadcrumb') }}">
    <ol role="list">
        <li><a href="{{ route($locale.'.home') }}">{{ __('studio.home') }}</a></li>
        <li><a href="{{ route($locale.'.catalog') }}">{{ __('studio.catalog') }}</a></li>
        @if (isset($parentCollection))
            <li><a href="{{ route($locale.'.collection', $parentCollection->text('slug')) }}">{{ $parentCollection->text('name') }}</a></li>
        @endif
        <li aria-current="page">{{ $title }}</li>
    </ol>
</nav>
