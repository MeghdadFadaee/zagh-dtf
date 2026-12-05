<div class="collection-grid">
    @foreach ($collections as $collection)
        <article class="collection-card {{ $loop->even ? 'collection-light' : 'collection-red' }}">
            <div class="collection-copy">
                <h3><a href="{{ route($locale.'.collection', $collection->text('slug')) }}">{{ $collection->text('name') }}</a></h3>
                <p>{{ $collection->text('description') }}</p>
                <a class="card-link" href="{{ route($locale.'.collection', $collection->text('slug')) }}">{{ __('studio.open_collection') }}</a>
                @include('studio.store.collection-offer', ['buyNow' => false])
            </div>
            @if ($collection->cover)
                <img src="{{ $collection->coverUrl() }}" alt="" width="1254" height="1254" loading="lazy">
            @endif
        </article>
    @endforeach
</div>
