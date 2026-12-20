// Lightbox list table: clicking a shortcode copies it (inc/custom-shortcode.php prints the field)
(function () {
    document.addEventListener('click', function (e) {
        var input = e.target.closest && e.target.closest('.lightboxBlockShortcode input');
        if (!input) {
            return;
        }
        var box = input.parentNode;
        var tooltip = box.querySelector('.tooltip');
        var label = tooltip.textContent;

        input.select();
        var done = function () {
            tooltip.textContent = box.getAttribute('data-copied');
            setTimeout(function () {
                tooltip.textContent = label;
            }, 1500);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(done, function () {
                document.execCommand('copy') && done();
            });
        } else if (document.execCommand('copy')) {
            done();
        }
    });
})();
