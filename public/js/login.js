/* Minivolt - spotlight halaman login */
(function () {
    var panel = document.getElementById('login-left');
    var spot = document.getElementById('login-spotlight');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!panel || !spot || reduceMotion) return;

    panel.addEventListener('pointermove', function (e) {
        var rect = panel.getBoundingClientRect();
        spot.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
        spot.style.setProperty('--my', (e.clientY - rect.top) + 'px');
        spot.style.opacity = '1';
    });

    panel.addEventListener('pointerleave', function () {
        spot.style.opacity = '0';
    });
})();
