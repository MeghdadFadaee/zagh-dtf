@extends('studio.store.layout', ['title' => __('store.support')])

@section('store-page-class', 'store-support-page')

@section('store-masthead')
    <header class="support-hero">
        <div class="support-hero-copy">
            <h1>{{ __('store.support') }}</h1>
            <p>{{ __('store.support_description') }}</p>
            <a class="button button-ghost" href="#support-message">{{ __('store.support_write') }}</a>
        </div>
        <div class="support-hero-mark" aria-hidden="true">
            <span></span>
            <span></span>
        </div>
    </header>
@endsection

@section('store-content')
    @php($locale = app()->getLocale())
    <div class="support-desk">
        <section id="support" class="support-thread" aria-labelledby="support-conversation-title">
            <header class="support-thread-header">
                <img src="{{ asset('zagh/raven-favicon.png') }}" width="42" height="42" alt="">
                <h2 id="support-conversation-title">{{ __('store.support_conversation') }}</h2>
            </header>
            @include('studio.store.conversation', [
                'messageUrl' => route($locale.'.store.support.message'),
                'messageInputId' => 'support-message',
            ])
        </section>

        <nav class="support-resources" aria-labelledby="support-resources-title">
            <h2 id="support-resources-title">{{ __('store.support_links') }}</h2>
            <ul>
                @foreach (['store.account' => 'store.support_account', 'guides' => 'studio.guides', 'catalog' => 'studio.catalog'] as $page => $label)
                    <li>
                        <a href="{{ route($locale.'.'.$page) }}">
                            {{ __($label) }}
                            <span class="support-resource-arrow" aria-hidden="true">↗</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
@endsection
