(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.scr-copy__btn') : null;
        if (!btn) { return; }
        var text = btn.getAttribute('data-copy');
        var label = btn.textContent;
        var done = function () {
            btn.textContent = btn.getAttribute('data-done') || 'OK';
            setTimeout(function () { btn.textContent = label; }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done);
        }
    });
}());
