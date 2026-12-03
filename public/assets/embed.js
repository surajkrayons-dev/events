(function () {
    'use strict';

    const script = document.currentScript;
    if (!script) return;

    const formUrl = script.dataset.url;
    const label = script.dataset.label || 'Register for event';

    try {
        const url = new URL(formUrl);
        if (url.origin !== new URL(script.src).origin || !url.pathname.includes('/r/')) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.setAttribute('aria-label', label);
        button.style.cssText = 'appearance:none;border:1px solid rgba(255,255,255,.35);border-radius:14px;padding:14px 24px;background:linear-gradient(135deg,#a33e26,#d7724f);box-shadow:0 12px 26px rgba(97,37,24,.25),inset 0 1px rgba(255,255,255,.32);color:#fff;font:700 15px system-ui,sans-serif;cursor:pointer;transition:transform .18s,box-shadow .18s';
        button.addEventListener('mouseenter', () => { button.style.transform = 'translateY(-2px)'; });
        button.addEventListener('mouseleave', () => { button.style.transform = ''; });
        button.addEventListener('click', () => {
            const width = Math.min(740, window.screen.availWidth);
            const height = Math.min(820, window.screen.availHeight);
            const left = Math.max(0, Math.round((window.screen.availWidth - width) / 2));
            const top = Math.max(0, Math.round((window.screen.availHeight - height) / 2));
            const popup = window.open(url.href, 'eventsRegistration', `popup=yes,width=${width},height=${height},left=${left},top=${top},resizable=yes,scrollbars=yes`);
            if (popup) popup.focus();
            else window.location.assign(url.href);
        });
        script.parentNode.insertBefore(button, script);
    } catch {
        // A malformed URL leaves the host page untouched.
    }
}());
