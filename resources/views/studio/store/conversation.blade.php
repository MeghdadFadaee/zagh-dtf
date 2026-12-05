@if ($messages?->count())
    <ol class="store-chat" aria-label="{{ __('store.support_messages') }}">
        @foreach (array_reverse($messages->items()) as $message)
            <li class="{{ $message->from_staff ? 'store-chat-staff' : 'store-chat-you' }}">
                <p class="store-chat-meta"><strong>{{ __($message->from_staff ? 'store.staff' : 'store.you') }}</strong>
                    <time datetime="{{ $message->created_at->toAtomString() }}">{{ $message->created_at->timezone('Asia/Tehran')->format('Y/m/d H:i') }}</time>
                </p>
                @if (filled($message->body))
                    <p class="store-text" dir="auto">{{ $message->body }}</p>
                @endif
                @if ($message->attachments->isNotEmpty())
                    <ul class="store-chat-files" aria-label="{{ __('store.attachments') }}">
                        @foreach ($message->attachments as $attachment)
                            <li>
                                <a href="{{ route(app()->getLocale().'.store.support.attachment', $attachment) }}" download>
                                    <span class="store-file-download" aria-hidden="true">↓</span><bdi>{{ $attachment->name }}</bdi>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ol>
    @if ($messages->hasPages())
        <nav class="store-actions store-chat-pagination" aria-label="{{ __('store.support_messages') }}">
            @if ($messages->previousPageUrl())
                <a class="text-link" href="{{ $messages->previousPageUrl() }}#support">{{ __('store.newer_messages') }}</a>
            @endif
            @if ($messages->nextPageUrl())
                <a class="text-link" href="{{ $messages->nextPageUrl() }}#support">{{ __('store.older_messages') }}</a>
            @endif
        </nav>
    @endif
@else
    <p class="store-chat-empty">{{ __('store.no_messages') }}</p>
@endif
<form class="store-form store-composer" method="post" action="{{ $messageUrl }}" enctype="multipart/form-data">
    @csrf
    <label>{{ __('store.attributes.body') }}
        <textarea name="body" maxlength="2000" rows="3" dir="auto" @isset($messageInputId) id="{{ $messageInputId }}" @endisset>{{ old('body') }}</textarea>
    </label>
    @php($uploads = \App\Support\SupportMessageAttachments::class)
    <label class="store-attach-field">{{ __('store.attachments') }}
        <input type="file" name="attachments[]" multiple accept="{{ implode(',', array_keys($uploads::TYPES)) }}"
            data-support-files data-max-files="{{ $uploads::MAX_FILES }}" data-max-file-bytes="{{ $uploads::maxFileKilobytes() * 1024 }}"
            data-max-total-bytes="{{ $uploads::maxTotalKilobytes() * 1024 }}" data-limit-message="{{ $uploads::hint() }}">
        <small>{{ $uploads::hint() }}</small>
    </label>
    <button class="button button-primary">{{ __('store.send_message') }}</button>
</form>
