<dialog id="session-prompt" aria-labelledby="session-heading"
        data-status="{{ route('session.status') }}" data-login="{{ route('login') }}"
        data-role="{{ auth()->user()->role }}" data-user="{{ auth()->id() }}" data-email="{{ auth()->user()->email }}"
        data-seconds="{{ config('session.lifetime') * 60 }}">
    <form method="dialog" class="stack">
        <h2 id="session-heading" class="session-title"></h2>
        <p data-message role="status"></p>
        <div data-auth hidden>
            <input type="hidden" autocomplete="username" value="{{ auth()->user()->email }}">
            <label for="resume-password">كلمة المرور</label>
            <input id="resume-password" type="password" dir="ltr" autocomplete="current-password" disabled required>
        </div>
        <p data-error role="alert" class="session-error"></p>
        <div class="actions">
            <button type="submit" class="btn-primary">إكمال الجلسة</button>
            <button type="button" class="btn-secondary" data-exit>خروج</button>
        </div>
    </form>
</dialog>
<style>
    #session-prompt { margin: auto; width: min(92vw, 26rem); color: var(--ink); background: white; border: 0; border-radius: 1rem; padding: 1.5rem; }
    #session-prompt::backdrop { background: rgb(15 16 18 / 90%); backdrop-filter: blur(12px); }
    #session-prompt .session-error { color: var(--red); }
    #session-prompt .session-error:empty { display: none; }
    #session-prompt .session-title { font-size: 1.25rem; margin: 0; }
</style>
<script src="{{ asset('js/session-prompt.js') . '?v=' . filemtime(public_path('js/session-prompt.js')) }}"></script>
