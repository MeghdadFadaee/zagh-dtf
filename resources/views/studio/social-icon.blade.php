<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false" data-social-icon="{{ $platform ?? 'link' }}">
    @switch($platform)
        @case('instagram')
            <rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/>
            <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/>
            <circle cx="17.5" cy="6.5" r="1.2"/>
            @break
        @case('telegram')
            <path d="M21 3 2.5 10.2a.8.8 0 0 0 .1 1.5l4.6 1.5 10.5-6.6-8.3 8.1v4l2.8-2.5 4.9 3.6c.7.5 1.3.2 1.5-.6l3-15.2c.2-.8-.2-1.2-.6-1Z"/>
            @break
        @case('discord')
            <path fill-rule="evenodd" d="M19.8 5.2a18 18 0 0 0-4.4-1.4l-.6 1.3a16 16 0 0 0-5.6 0l-.6-1.3a18 18 0 0 0-4.4 1.4C1.4 9.3.7 13.3 1.1 17.3a18 18 0 0 0 5.4 2.7l1.2-1.9-1.7-.8.4-.3c3.6 1.7 7.6 1.7 11.2 0l.4.3-1.7.8 1.2 1.9a18 18 0 0 0 5.4-2.7c.5-4.6-.8-8.6-3.1-12.1ZM8.5 15c-1.1 0-2-1-2-2.2 0-1.3.9-2.3 2-2.3s2 .9 2 2.3c0 1.2-.9 2.2-2 2.2Zm7 0c-1.1 0-2-1-2-2.2 0-1.3.9-2.3 2-2.3s2 .9 2 2.3c0 1.2-.9 2.2-2 2.2Z"/>
            @break
        @case('youtube')
            <path fill-rule="evenodd" d="M1.5 8.4A3.4 3.4 0 0 1 4.8 5h14.4a3.4 3.4 0 0 1 3.3 3.4v7.2a3.4 3.4 0 0 1-3.3 3.4H4.8a3.4 3.4 0 0 1-3.3-3.4V8.4Zm8.5.1v7l6-3.5-6-3.5Z"/>
            @break
        @case('tiktok')
            <path d="M14 2h3c.3 2.8 2 4.5 4.8 4.8v3a8 8 0 0 1-4.8-1.7v7.7a6.2 6.2 0 1 1-6.2-6.2h.8v3.1h-.8a3.1 3.1 0 1 0 3.2 3.1V2Z"/>
            @break
        @case('facebook')
            <path d="M14 22v-9h3l.5-3.5H14V7.3c0-1 .3-1.7 1.8-1.7h2V2.4c-.4 0-1.6-.2-2.9-.2-3 0-5 1.8-5 5v2.3H6.5V13h3.4v9H14Z"/>
            @break
        @case('x')
            <path d="M18.8 3h3.1l-6.8 7.8L23 21h-6.2l-4.9-6.4L6.3 21H3.2l7.3-8.4L2.9 3h6.4l4.4 5.8L18.8 3ZM17.9 19.2h1.7L8.4 4.7H6.6l11.3 14.5Z"/>
            @break
        @case('whatsapp')
            <path d="M4.3 17.1 3 21l4.1-1.1a9 9 0 1 0-2.8-2.8Z" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="1.8"/>
            <path d="M9.1 7.1c-.3-.4-.8-.4-1.2 0-1.3 1.3-.8 3.4 1.4 5.7 2.1 2.2 4.7 3.4 6.3 2.1.6-.4 1.1-1.6.5-1.9l-2.1-1c-.5-.2-.8.8-1.3.9-.7 0-2.8-2.1-2.8-2.8 0-.5 1-.9.8-1.4L9.1 7.1Z"/>
            @break
        @default
            <path d="M10 13a3.5 3.5 0 0 0 5 .1l4-4a3.5 3.5 0 0 0-5-5l-1.8 1.8m1.8 5a3.5 3.5 0 0 0-5-.1l-4 4a3.5 3.5 0 0 0 5 5l1.8-1.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
    @endswitch
</svg>
