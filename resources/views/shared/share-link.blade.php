<div class="field">
    <span>{{ $label }}</span>
    <div class="link-control" data-copy>
        <input type="url" aria-label="{{ $label }}" value="{{ $url }}" readonly data-copy-value>
        <button class="button secondary compact" type="button" data-copy-button hidden>Copy link</button>
        <span class="sr-only" aria-live="polite" data-copy-status></span>
    </div>
</div>
