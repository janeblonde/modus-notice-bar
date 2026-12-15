/* Modus Notice Bar */
(function () {
    'use strict';

    var STORE = 'mnbDismissed';
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function config(bar) {
        try {
            return JSON.parse(bar.getAttribute('data-mnb')) || {};
        } catch (e) {
            return {};
        }
    }

    /* Apply each message's "show from" / "show until" in the browser as well,
       so a cached page still starts and stops messages on time. */
    function currentItems(bar) {
        var now = Date.now() / 1000;
        var items = [];
        Array.prototype.forEach.call(bar.querySelectorAll('.mnb__item'), function (item) {
            var from = parseInt(item.getAttribute('data-from'), 10) || 0;
            var until = parseInt(item.getAttribute('data-until'), 10) || 0;
            if ((from && from > now) || (until && until <= now)) {
                item.parentNode.removeChild(item);
            } else {
                item.hidden = false;
                items.push(item);
            }
        });
        return items;
    }

    function setupDismiss(bar, cfg) {
        var close = bar.querySelector('.mnb__close');
        if (!close) {
            return;
        }
        close.addEventListener('click', function () {
            var hash = bar.getAttribute('data-hash');
            var days = parseInt(cfg.dismissDays, 10) || 0;
            try {
                if (days > 0) {
                    localStorage.setItem(STORE, JSON.stringify({ h: hash, u: Date.now() + days * 864e5 }));
                } else {
                    sessionStorage.setItem(STORE, hash);
                }
            } catch (e) { /* storage blocked: the bar just comes back next page */ }
            bar.hidden = true;
        });
    }

    function setupPause(bar) {
        var button = bar.querySelector('.mnb__pause');
        if (!button) {
            return;
        }
        button.hidden = false;
        button.addEventListener('click', function () {
            var paused = bar.classList.toggle('is-paused');
            button.setAttribute('aria-pressed', paused ? 'true' : 'false');
            button.setAttribute('aria-label', button.getAttribute(paused ? 'data-label-play' : 'data-label-pause'));
        });
    }

    function ticker(bar, cfg) {
        var viewport = bar.querySelector('.mnb__viewport');
        var list = bar.querySelector('.mnb__list');
        var speed = Math.max(10, parseInt(cfg.speed, 10) || 60);
        var track = document.createElement('div');
        var lastWidth = 0;
        var lastCopies = 0;

        track.className = 'mnb__track';
        viewport.insertBefore(track, list);
        track.appendChild(list);
        bar.classList.add('is-ready');

        function build() {
            var width = list.getBoundingClientRect().width;
            if (!width) {
                return;
            }
            // Enough copies that the track never runs out while one list-width scrolls by.
            var copies = Math.max(1, Math.ceil(viewport.clientWidth / width));
            if (Math.abs(width - lastWidth) < 1 && copies === lastCopies) {
                return;
            }
            lastWidth = width;
            lastCopies = copies;

            while (track.lastChild !== list) {
                track.removeChild(track.lastChild);
            }
            for (var i = 0; i < copies; i++) {
                var clone = list.cloneNode(true);
                clone.setAttribute('aria-hidden', 'true');
                Array.prototype.forEach.call(clone.querySelectorAll('a'), function (a) {
                    a.setAttribute('tabindex', '-1');
                });
                track.appendChild(clone);
            }
            track.style.setProperty('--mnb-shift', -width + 'px');
            track.style.setProperty('--mnb-duration', (width / speed).toFixed(2) + 's');
        }

        build();
        if (window.ResizeObserver) {
            new ResizeObserver(build).observe(viewport);
        } else {
            window.addEventListener('resize', build);
        }
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(build);
        }

        viewport.addEventListener('focusin', function () {
            bar.classList.add('is-focused');
        });
        viewport.addEventListener('focusout', function () {
            bar.classList.remove('is-focused');
            viewport.scrollLeft = 0;
        });

        setupPause(bar);
    }

    function rotate(bar, cfg, items) {
        var index = 0;
        var hover = false;
        var interval = Math.max(2, parseInt(cfg.interval, 10) || 6) * 1000;

        bar.classList.add('is-ready');
        items[0].classList.add('is-active');
        if (items.length < 2) {
            return;
        }

        bar.addEventListener('mouseenter', function () { hover = true; });
        bar.addEventListener('mouseleave', function () { hover = false; });

        window.setInterval(function () {
            if (hover || document.hidden || bar.classList.contains('is-paused') || bar.contains(document.activeElement)) {
                return;
            }
            items[index].classList.remove('is-active');
            index = (index + 1) % items.length;
            items[index].classList.add('is-active');
        }, interval);

        setupPause(bar);
    }

    function init(bar) {
        if (bar.mnbReady) {
            return;
        }
        bar.mnbReady = true;

        var cfg = config(bar);
        var items = currentItems(bar);

        if (!items.length) {
            bar.hidden = true;
            return;
        }
        if (!bar.hasAttribute('data-dismissed')) {
            bar.hidden = false;
        }

        setupDismiss(bar, cfg);

        if (reducedMotion) {
            return; // stays a plain banner
        }
        if (cfg.style === 'ticker') {
            ticker(bar, cfg);
        } else if (cfg.style === 'rotate') {
            rotate(bar, cfg, items);
        }
    }

    function initAll() {
        Array.prototype.forEach.call(document.querySelectorAll('.mnb'), init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
