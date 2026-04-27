(function () {
    function applyTheme(theme) {
        var body = document.body;
        if (!body) return;
        body.classList.toggle('theme-dark', theme === 'dark');
        body.setAttribute('data-theme', theme);
        try { localStorage.setItem('theme', theme); } catch (e) {}

        var toggles = document.querySelectorAll('[data-theme-toggle]');
        toggles.forEach(function (btn) {
            btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
            var label = btn.querySelector('[data-theme-label]');
            if (label) {
                label.textContent = theme === 'dark' ? 'Dark' : 'Light';
            }
        });

        var auth = body.getAttribute('data-auth');
        var csrf = document.querySelector('meta[name="csrf-token"]');
        if (auth === '1' && csrf) {
            fetch('/theme', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf.getAttribute('content')
                },
                body: JSON.stringify({ theme: theme })
            }).catch(function () {});
        }
    }

    function resolveInitialTheme() {
        var body = document.body;
        if (!body) return 'light';
        var userTheme = body.getAttribute('data-user-theme') || 'light';
        var stored = null;
        try { stored = localStorage.getItem('theme'); } catch (e) {}
        return stored || userTheme || 'light';
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-theme-toggle]');
        if (!button) return;
        event.preventDefault();
        var current = document.body.classList.contains('theme-dark') ? 'dark' : 'light';
        applyTheme(current === 'dark' ? 'light' : 'dark');
    });

    document.addEventListener('DOMContentLoaded', function () {
        applyTheme(resolveInitialTheme());
    });
})();
