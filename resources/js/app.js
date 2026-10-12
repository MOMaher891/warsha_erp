import './bootstrap';
import Chart from 'chart.js/auto';

window.Chart = Chart;

// Global theme helper
window.toggleDarkMode = function () {
    const isDark = document.documentElement.classList.toggle('dark');
    const mode = isDark ? 'dark' : 'light';
    localStorage.setItem('theme_mode', mode);
    window.dispatchEvent(new CustomEvent('themeChanged', { detail: { isDark } }));

    // Persist to user record in DB
    fetch('/user/theme', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        },
        body: JSON.stringify({ theme_mode: mode })
    }).catch(() => {});
};

// ========================================================
// GLOBAL DOUBLE-CLICK & DUPLICATE FORM SUBMISSION SHIELD
// ========================================================
document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!form || form.tagName !== 'FORM') return;

    // Check if form is already in submitting state
    if (form.dataset.submitting === 'true') {
        e.preventDefault();
        e.stopImmediatePropagation();
        return false;
    }

    // Mark as currently submitting
    form.dataset.submitting = 'true';

    // Immediately disable submit buttons on form to prevent double-clicks
    setTimeout(() => {
        const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        submitButtons.forEach(btn => {
            btn.disabled = true;
            btn.style.pointerEvents = 'none';
            btn.classList.add('opacity-75', 'cursor-not-allowed');

            if (!btn.dataset.originalContent && btn.tagName === 'BUTTON') {
                btn.dataset.originalContent = btn.innerHTML;
                btn.innerHTML = `<span class="inline-block animate-spin ml-1.5">⏳</span> جاري الحفظ...`;
            }
        });
    }, 10);

    // Safety fallback: re-enable after 6 seconds in case navigation was cancelled
    setTimeout(() => {
        if (form.dataset.submitting === 'true') {
            delete form.dataset.submitting;
            const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitButtons.forEach(btn => {
                btn.disabled = false;
                btn.style.pointerEvents = '';
                btn.classList.remove('opacity-75', 'cursor-not-allowed');
                if (btn.dataset.originalContent) {
                    btn.innerHTML = btn.dataset.originalContent;
                    delete btn.dataset.originalContent;
                }
            });
        }
    }, 6000);
}, true);

// Reset state when user navigates back via bfcache
window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting="true"]').forEach(form => {
        delete form.dataset.submitting;
        const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        submitButtons.forEach(btn => {
            btn.disabled = false;
            btn.style.pointerEvents = '';
            btn.classList.remove('opacity-75', 'cursor-not-allowed');
            if (btn.dataset.originalContent) {
                btn.innerHTML = btn.dataset.originalContent;
                delete btn.dataset.originalContent;
            }
        });
    });
});
