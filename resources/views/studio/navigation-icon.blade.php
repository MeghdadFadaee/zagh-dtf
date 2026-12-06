<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch ($icon)
        @case ('cart')
            <path d="M5 8h14l1.5 13h-17L5 8Z M9 10V6a3 3 0 0 1 6 0v4"/>
            @break
        @case ('plus')
            <path d="M5 12h14 M12 5v14"/>
            @break
        @case ('minus')
            <path d="M5 12h14"/>
            @break
        @case ('trash')
            <path d="M4 7h16 M9 7V4h6v3 M7 7l1 13h8l1-13 M10.5 10v6 M13.5 10v6"/>
            @break
        @case ('language')
            <circle cx="12" cy="12" r="9"/>
            <path d="M3 12h18 M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18Z"/>
            @break
        @case ('account')
            <circle cx="12" cy="8" r="3.5"/>
            <path d="M4.5 20v-1a5 5 0 0 1 5-5h5a5 5 0 0 1 5 5v1"/>
            @break
        @case ('mobile')
            <rect x="7" y="3" width="10" height="18" rx="2"/>
            <path d="M11 17h2"/>
            @break
        @case ('overview')
            <path d="m3 11 9-7 9 7 M6 10v10h12V10 M10 20v-5h4v5"/>
            @break
        @case ('orders')
            <path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z M3 7l9 4 9-4 M12 11v10 M7.5 5l9 4"/>
            @break
        @case ('support')
            <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l1.5-3.5A7.5 7.5 0 1 1 20 11.5Z M9 11.5h7 M9 14.5h4"/>
            @break
        @case ('sign-out')
            <path d="M11 5H5v14h6 M10 12h11m-4-4 4 4-4 4"/>
            @break
    @endswitch
</svg>
