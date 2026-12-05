@extends('studio.store.customer-layout', ['title' => __('store.support')])

@section('store-header')
    <p class="customer-intro">{{ __('store.support_description') }}</p>
@endsection

@section('store-content')
    @php($locale = app()->getLocale())
    <div class="support-desk">
        <nav class="support-inbox" aria-labelledby="support-inbox-title">
            <h2 id="support-inbox-title">{{ __('store.customer_area.conversations') }}</h2>
            <a class="support-inbox-current" href="{{ route($locale.'.store.support') }}" aria-current="page">
                @include('studio.navigation-icon', ['icon' => 'support'])
                {{ __('store.customer_area.general_conversation') }}
            </a>
            @if ($orderConversations->isNotEmpty())
                <h3>{{ __('store.customer_area.order_conversations') }}</h3>
                <ul role="list">
                    @foreach ($orderConversations as $orderConversation)
                        <li>
                            <a href="{{ route($locale.'.store.order', $orderConversation->order).'#support' }}">
                                <span>{{ __('store.customer_area.order_reference') }} <bdi dir="ltr">#{{ substr($orderConversation->order->number, -8) }}</bdi></span>
                                <span class="navigation-arrow" aria-hidden="true"></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            <a class="text-link support-find-order" href="{{ route($locale.'.store.orders') }}">{{ __('store.customer_area.find_order') }}</a>
        </nav>

        <section id="support" class="support-thread" aria-labelledby="support-conversation-title">
            <header class="support-thread-header">
                <img src="{{ asset('zagh/raven-favicon.png') }}" width="42" height="42" alt="">
                <h2 id="support-conversation-title">{{ __('store.support_conversation') }}</h2>
                @if ($messages?->isNotEmpty())
                    <a class="text-link" href="#support-message">{{ __('store.support_write') }}</a>
                @endif
            </header>
            @include('studio.store.conversation', [
                'messageUrl' => route($locale.'.store.support.message'),
                'messageInputId' => 'support-message',
            ])
        </section>
    </div>
@endsection
