<style>
    .studio-conversation {
        --conversation-surface: #fff;
        --conversation-canvas: #f7f5f4;
        --conversation-line: #e6dce0;
        --conversation-ink: #271f23;
        --conversation-muted: #64565d;
        --conversation-customer: #fff;
        --conversation-reply: #fae7ec;
        --conversation-reply-line: #edcad4;
        --conversation-accent: #9c2140;
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(14rem, 17rem);
        gap: 1.25rem;
        align-items: start;
        color: var(--conversation-ink);
    }

    .dark .studio-conversation {
        --conversation-surface: #18181b;
        --conversation-canvas: #101013;
        --conversation-line: #353037;
        --conversation-ink: #f7f1f3;
        --conversation-muted: #c7b9c1;
        --conversation-customer: #252328;
        --conversation-reply: #41242e;
        --conversation-reply-line: #6b3b4b;
        --conversation-accent: #ff9aaf;
    }

    .studio-conversation-thread,
    .studio-conversation-context {
        min-inline-size: 0;
        border: 1px solid var(--conversation-line);
        border-radius: .85rem;
        background: var(--conversation-surface);
    }

    .studio-conversation-header,
    .studio-conversation-context-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .55rem;
        padding: .95rem clamp(.85rem, 2.5vw, 1.4rem);
        border-block-end: 1px solid var(--conversation-line);
    }

    .studio-conversation-header {
        border-block-start: 2px solid var(--conversation-accent);
        border-radius: .8rem .8rem 0 0;
    }

    .studio-conversation h2 { font-size: 1rem; font-weight: 750; }

    .studio-conversation-heading-icon {
        inline-size: 1.3rem;
        block-size: 1.3rem;
        color: var(--conversation-accent);
    }

    .studio-conversation-transcript,
    .studio-conversation-empty {
        padding: clamp(.85rem, 3vw, 1.65rem);
        background: var(--conversation-canvas);
    }

    .studio-conversation-empty {
        display: grid;
        place-items: center;
        min-block-size: 9rem;
        color: var(--conversation-muted);
        text-align: center;
    }

    .studio-conversation-day {
        display: flex;
        align-items: center;
        gap: .7rem;
        margin-block-end: 1.1rem;
        color: var(--conversation-muted);
        font-size: .75rem;
    }

    .studio-conversation-day:not(:first-child) { margin-block-start: 1.25rem; }

    .studio-conversation-day::before,
    .studio-conversation-day::after {
        content: "";
        flex: 1;
        border-block-start: 1px solid var(--conversation-line);
    }

    .studio-conversation-messages {
        display: grid;
        gap: .85rem;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .studio-conversation-message {
        display: flex;
        align-items: end;
        gap: .5rem;
        max-inline-size: min(86%, 34rem);
        justify-self: start;
    }

    .studio-conversation-message.is-reply {
        flex-direction: row-reverse;
        justify-self: end;
    }

    .studio-conversation-avatar {
        display: grid;
        place-items: center;
        flex: none;
        inline-size: 2rem;
        block-size: 2rem;
        border: 1px solid var(--conversation-line);
        border-radius: 50%;
        color: var(--conversation-muted);
        background: var(--conversation-surface);
    }

    .studio-conversation-avatar svg,
    .studio-conversation-files svg {
        flex: none;
        inline-size: 1rem;
        block-size: 1rem;
    }

    .studio-conversation-message.is-reply .studio-conversation-avatar {
        border-color: var(--conversation-reply-line);
        color: var(--conversation-accent);
    }

    .studio-conversation-bubble {
        min-inline-size: 0;
        padding: .55rem .85rem;
        border: 1px solid var(--conversation-line);
        border-radius: .65rem;
        border-end-start-radius: .2rem;
        background: var(--conversation-customer);
    }

    .studio-conversation-message.is-reply .studio-conversation-bubble {
        border-color: var(--conversation-reply-line);
        border-end-start-radius: .65rem;
        border-end-end-radius: .2rem;
        background: var(--conversation-reply);
    }

    .studio-conversation-byline {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        gap: .15rem .65rem;
        color: var(--conversation-muted);
        font-size: .75rem;
    }

    .studio-conversation-byline strong { color: var(--conversation-ink); }

    .studio-conversation-body {
        margin-block-start: .2rem;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        font-size: .92rem;
    }

    .studio-conversation-files {
        display: grid;
        gap: .3rem;
        margin: .4rem 0 0;
        padding: 0;
        list-style: none;
    }

    .studio-conversation-files a {
        display: flex;
        align-items: center;
        gap: .4rem;
        padding: .3rem .5rem;
        border: 1px solid var(--conversation-line);
        border-radius: .4rem;
        background: var(--conversation-surface);
        color: var(--conversation-ink);
        font-size: .79rem;
        overflow-wrap: anywhere;
    }

    .studio-conversation-files a:hover { color: var(--conversation-accent); text-decoration: underline; }

    .studio-conversation-pages,
    .studio-conversation-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
    }

    .studio-conversation-pages { margin-block-start: 1rem; }

    .studio-conversation-footer {
        justify-content: end;
        padding: .8rem clamp(.85rem, 2.5vw, 1.4rem);
        border-block-start: 1px solid var(--conversation-line);
    }

    .studio-conversation-context dl {
        display: grid;
        gap: .8rem;
        padding: 1rem clamp(.85rem, 2.5vw, 1.4rem);
    }

    .studio-conversation-context dt { color: var(--conversation-muted); font-size: .78rem; }
    .studio-conversation-context dd { font-size: .9rem; font-weight: 650; overflow-wrap: anywhere; }

    @media (max-width: 760px) {
        .studio-conversation { grid-template-columns: 1fr; gap: .85rem; }
        .studio-conversation-message { max-inline-size: 96%; }
    }
</style>
