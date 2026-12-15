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

    /* One message on show at a time (the only message, or the active one when
       rotating): the bar itself takes that message's colours. */
    function colourBar(bar, cfg, item) {
        var bg = (item && item.getAttribute('data-bg')) || cfg.bg;
        var fg = (item && item.getAttribute('data-fg')) || cfg.fg;
        if (bg) {
            bar.style.setProperty('--mnb-bg', bg);
        }
        if (fg) {
            bar.style.setProperty('--mnb-fg', fg);
        }
    }

    /* Image links open in a pop-up. One <dialog> is shared by every bar on the page. */
    var modal = null;

    function openImage(bar, link) {
        if (!modal) {
            modal = document.createElement('dialog');
            modal.className = 'mnb-modal';
            modal.innerHTML = '<img class="mnb-modal__image" alt="">' +
                '<button type="button" class="mnb-modal__close">' +
                '<svg width="16" height="16" viewBox="0 0 14 14" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M2 2l10 10M12 2L2 12"/></svg>' +
                '</button>';
            document.body.appendChild(modal);
            modal.querySelector('.mnb-modal__close').addEventListener('click', function () {
                modal.close();
            });
            // A click on the dialog element itself is a click on the backdrop.
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    modal.close();
                }
            });
            modal.addEventListener('close', function () {
                document.documentElement.classList.remove('mnb-modal-open');
                Array.prototype.forEach.call(document.querySelectorAll('.mnb.is-modal-open'), function (b) {
                    b.classList.remove('is-modal-open');
                });
            });
        }
        var text = link.textContent.replace(/\s+/g, ' ').trim();
        var image = modal.querySelector('.mnb-modal__image');
        image.removeAttribute('src');
        image.alt = text;
        image.src = link.href;
        modal.setAttribute('aria-label', text);
        modal.querySelector('.mnb-modal__close').setAttribute('aria-label', bar.getAttribute('data-label-close') || 'Close');
        bar.classList.add('is-modal-open');
        document.documentElement.classList.add('mnb-modal-open');
        modal.showModal();
    }

    function setupImages(bar) {
        if (!window.HTMLDialogElement) {
            return; // very old browser: the link just opens the image
        }
        bar.addEventListener('click', function (event) {
            var link = event.target.closest ? event.target.closest('a[data-mnb-image]') : null;
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.button) {
                return;
            }
            event.preventDefault();
            openImage(bar, link);
        });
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
        colourBar(bar, cfg, items[0]);
        if (items.length < 2) {
            return;
        }

        bar.addEventListener('mouseenter', function () { hover = true; });
        bar.addEventListener('mouseleave', function () { hover = false; });

        window.setInterval(function () {
            if (hover || document.hidden || bar.classList.contains('is-paused') || bar.classList.contains('is-modal-open') || bar.contains(document.activeElement)) {
                return;
            }
            // "is-leaving" lets the vertical style scroll the old message out
            // at the bottom before it goes back to wait above the bar.
            var previous = items[index];
            previous.classList.remove('is-active');
            previous.classList.add('is-leaving');
            window.setTimeout(function () {
                previous.classList.remove('is-leaving');
            }, 700);
            index = (index + 1) % items.length;
            items[index].classList.add('is-active');
            colourBar(bar, cfg, items[index]);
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

        // The schedule may have left a different number of messages than the
        // server counted when the page was built.
        var single = items.length === 1;
        bar.classList.toggle('mnb--single', single);
        colourBar(bar, cfg, single ? items[0] : null);

        setupDismiss(bar, cfg);
        setupImages(bar);

        if (reducedMotion) {
            return; // stays a plain banner
        }
        if (cfg.style === 'ticker') {
            ticker(bar, cfg);
        } else if (cfg.style === 'rotate' || cfg.style === 'vertical') {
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
