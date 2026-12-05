<div class="studio-conversation">
    <section class="studio-conversation-thread" aria-labelledby="studio-conversation-title">
        <header class="studio-conversation-header">
            <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="studio-conversation-heading-icon" />
            <h2 id="studio-conversation-title">{{ __('store.admin.conversation_title') }}</h2>
        </header>

        @if ($messages->isEmpty())
            <p class="studio-conversation-empty">{{ __('store.no_messages') }}</p>
        @else
            @php($messageDays = $messages->getCollection()->reverse()->groupBy(fn ($message) => $message->created_at->timezone('Asia/Tehran')->format('Y/m/d')))
            <div class="studio-conversation-transcript">
                @foreach ($messageDays as $day => $dayMessages)
                    <div class="studio-conversation-day"><bdi dir="ltr">{{ $day }}</bdi></div>
                    <ol class="studio-conversation-messages" aria-label="{{ __('store.support_messages') }} {{ $day }}">
                        @foreach ($dayMessages as $message)
                            <li @class(['studio-conversation-message', 'is-reply' => $message->from_staff])>
                                <div class="studio-conversation-avatar" aria-hidden="true">
                                    <x-filament::icon :icon="$message->from_staff ? 'heroicon-o-chat-bubble-oval-left' : 'heroicon-o-user'" />
                                </div>
                                <div class="studio-conversation-bubble">
                                    <div class="studio-conversation-byline">
                                        <strong>{{ __($message->from_staff ? 'store.staff' : 'store.customer') }}</strong>
                                        <time datetime="{{ $message->created_at->toAtomString() }}" dir="ltr">{{ $message->created_at->timezone('Asia/Tehran')->format('H:i') }}</time>
                                    </div>
                                    @if (filled($message->body))
                                        <p class="studio-conversation-body" dir="auto">{{ $message->body }}</p>
                                    @endif
                                    @if ($message->attachments->isNotEmpty())
                                        <ul class="studio-conversation-files" aria-label="{{ __('store.attachments') }}">
                                            @foreach ($message->attachments as $attachment)
                                                <li>
                                                    <a href="{{ route('studio.support.attachment', $attachment) }}" download>
                                                        <x-filament::icon icon="heroicon-o-arrow-down-tray" />
                                                        <bdi>{{ $attachment->name }}</bdi>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endforeach
                @if ($messages->hasPages())
                    <nav class="studio-conversation-pages" aria-label="{{ __('store.support_messages') }}">
                        @if ($messages->nextPageUrl())
                            <x-filament::button tag="a" color="gray" :href="$messages->nextPageUrl()">{{ __('store.older_messages') }}</x-filament::button>
                        @endif
                        @if ($messages->previousPageUrl())
                            <x-filament::button tag="a" color="gray" :href="$messages->previousPageUrl()">{{ __('store.newer_messages') }}</x-filament::button>
                        @endif
                    </nav>
                @endif
            </div>
        @endif

        <footer class="studio-conversation-footer">
            {{ $schemaComponent->getLivewire()->replyAction }}
        </footer>
    </section>

    <aside class="studio-conversation-context" aria-labelledby="studio-conversation-context-title">
        <header class="studio-conversation-context-header">
            <h2 id="studio-conversation-context-title">{{ __('store.admin.conversation_customer') }}</h2>
            <x-filament::badge :color="$conversation->needs_reply ? 'warning' : 'gray'">
                {{ __($conversation->needs_reply ? 'store.admin.needs_reply' : 'store.admin.no_reply_pending') }}
            </x-filament::badge>
        </header>
        <dl>
            @if (filled($conversation->customer->name))
                <div>
                    <dt>{{ __('store.attributes.name') }}</dt>
                    <dd dir="auto">{{ $conversation->customer->name }}</dd>
                </div>
            @endif
            <div>
                <dt>{{ __('store.attributes.phone') }}</dt>
                <dd><bdi dir="ltr">{{ $conversation->customer->phone }}</bdi></dd>
            </div>
            @if ($conversation->updated_at)
                <div>
                    <dt>{{ __('store.admin.last_activity') }}</dt>
                    <dd><time datetime="{{ $conversation->updated_at->toAtomString() }}" dir="ltr">{{ $conversation->updated_at->timezone('Asia/Tehran')->format('Y/m/d H:i') }}</time></dd>
                </div>
            @endif
        </dl>
    </aside>
</div>
