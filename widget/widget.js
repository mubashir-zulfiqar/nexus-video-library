(function () {
    'use strict';

    /* ════════════════════════════════════════════════════════════════════════
       STATE MANAGER  — per widget + per folder, persisted in localStorage
       ════════════════════════════════════════════════════════════════════════ */
    var STORAGE_PREFIX = 'nvl_';

    function loadState(key) {
        try {
            var raw = localStorage.getItem(STORAGE_PREFIX + key);
            return raw ? JSON.parse(raw) : null;
        } catch (e) { return null; }
    }

    function saveState(key, data) {
        try {
            localStorage.setItem(STORAGE_PREFIX + key, JSON.stringify(data));
        } catch (e) {}
    }

    /* ════════════════════════════════════════════════════════════════════════
       ANIMATION HELPERS
       ════════════════════════════════════════════════════════════════════════ */
    var ANIM_MS = 300;

    /**
     * Animate max-height from its current rendered value to `targetPx`.
     * Uses CSS transition — we just set the value and let the browser handle it.
     */
    function animateTo(el, targetPx) {
        // Read current rendered height (not max-height property)
        var currentH = el.getBoundingClientRect().height;

        // Pin to current height first (stop any in-flight transition)
        el.style.transition = 'none';
        el.style.maxHeight  = currentH + 'px';

        // Force reflow so the pinned value registers before we re-enable transition
        // eslint-disable-next-line no-unused-expressions
        el.offsetHeight;

        // Re-enable transition then slide to target
        el.style.transition = 'max-height ' + ANIM_MS + 'ms ease';
        el.style.maxHeight  = targetPx + 'px';
    }

    /**
     * Collapse extras wrap to 0.
     */
    function collapseExtras(wrap) {
        animateTo(wrap, 0);
        wrap.setAttribute('aria-expanded', 'false');
    }

    /**
     * Expand extras wrap to the full height of its visible contents.
     * Temporarily lifts max-height restriction to measure scrollHeight.
     */
    function expandExtras(wrap) {
        var saved = wrap.style.maxHeight;
        wrap.style.transition = 'none';
        wrap.style.maxHeight  = 'none';
        var fullH = wrap.scrollHeight;
        wrap.style.maxHeight  = saved || '0px';
        // eslint-disable-next-line no-unused-expressions
        wrap.offsetHeight; // reflow
        wrap.style.transition = 'max-height ' + ANIM_MS + 'ms ease';
        wrap.style.maxHeight  = fullH + 'px';
        wrap.setAttribute('aria-expanded', 'true');
    }

    /* ════════════════════════════════════════════════════════════════════════
       PER-SECTION LOGIC
       ════════════════════════════════════════════════════════════════════════ */

    /**
     * Return { extrasShown, isFullyOpen } for a section by reading its DOM state.
     */
    function getSectionState(section) {
        var extrasWrap = section.querySelector('.nvl-extras-wrap');
        if (!extrasWrap) return { extrasShown: 0, isFullyOpen: false };

        var extras = Array.from(extrasWrap.querySelectorAll('.nvl-fe-card'));
        var shown  = extras.filter(function (c) { return !c.classList.contains('nvl-chunk-hidden'); }).length;
        var total  = extras.length;
        return { extrasShown: shown, isFullyOpen: shown >= total };
    }

    /**
     * Set how many extra cards are visible (without animation).
     * Called during page-load state restore.
     */
    function setExtrasShown(section, count) {
        var extrasWrap = section.querySelector('.nvl-extras-wrap');
        if (!extrasWrap) return;

        var extras = Array.from(extrasWrap.querySelectorAll('.nvl-fe-card'));
        extras.forEach(function (card, i) {
            card.classList.toggle('nvl-chunk-hidden', i >= count);
        });
    }

    /**
     * Mark a section as active (highlight + label) or inactive.
     */
    function setActive(section, active) {
        section.classList.toggle('nvl-is-active', active);
    }

    /**
     * Sync the show-more button label & chevron to current shown state.
     */
    function syncButton(section) {
        var btn        = section.querySelector('.nvl-show-more-btn');
        if (!btn) return;

        var chunk      = parseInt(section.dataset.chunk)       || 5;
        var extrasTotal= parseInt(section.dataset.extrasTotal) || 0;
        var state      = getSectionState(section);
        var remaining  = extrasTotal - state.extrasShown;

        var labelEl = btn.querySelector('.nvl-btn-label');
        var countEl = btn.querySelector('.nvl-more-count');

        if (state.isFullyOpen) {
            // All extras visible → "Show Less"
            if (labelEl) labelEl.textContent = 'Show less';
            if (countEl) countEl.textContent = '';
            btn.classList.add('nvl-is-expanded');
        } else {
            // More to load → "Show More (+N)"
            var nextChunk = Math.min(chunk, remaining);
            if (labelEl) labelEl.textContent = 'Show more';
            if (countEl) countEl.textContent = '(+' + nextChunk + ')';
            btn.classList.remove('nvl-is-expanded');
        }
    }

    /**
     * Collapse a section fully (back to initial count, animate closed).
     */
    function collapseSection(section, wrap) {
        var remembers  = getWidgetRemember(section);
        var stateKey   = section.dataset.stateKey;

        // Animate wrap closed
        collapseExtras(wrap);

        // After animation ends, reset all extras to hidden
        setTimeout(function () {
            setExtrasShown(section, 0); // hide ALL extras — JS reveals them chunk-by-chunk on next expand
            syncButton(section);

            if (remembers && stateKey) {
                saveState(stateKey, { extrasShown: 0 });
            }
        }, ANIM_MS);

        setActive(section, false);
    }

    /**
     * Expand a section by one more chunk.
     * Returns the new extrasShown count.
     */
    function expandSection(section, wrap) {
        var chunk      = parseInt(section.dataset.chunk)       || 5;
        var extrasTotal= parseInt(section.dataset.extrasTotal) || 0;
        var remembers  = getWidgetRemember(section);
        var stateKey   = section.dataset.stateKey;
        var state      = getSectionState(section);

        var newShown = Math.min(state.extrasShown + chunk, extrasTotal);
        setExtrasShown(section, newShown);
        expandExtras(wrap);
        setActive(section, true);
        syncButton(section);

        // Save state
        if (remembers && stateKey) {
            saveState(stateKey, { extrasShown: newShown });
        }

        return newShown;
    }

    /**
     * "Show Less" handler — collapse back to 0 extras visible.
     */
    function showLessSection(section, wrap) {
        var remembers = getWidgetRemember(section);
        var stateKey  = section.dataset.stateKey;

        collapseExtras(wrap);
        setTimeout(function () {
            setExtrasShown(section, 0); // hide ALL extras so syncButton reads isFullyOpen=false
            syncButton(section);
            if (remembers && stateKey) {
                saveState(stateKey, { extrasShown: 0 });
            }
        }, ANIM_MS);

        setActive(section, false);
    }

    function getWidgetRemember(section) {
        var wrap = section.closest('.nvl-widget-wrap');
        return wrap && wrap.dataset.remember === '1';
    }

    /* ════════════════════════════════════════════════════════════════════════
       ACCORDION — collapse all other sections in the same widget
       ════════════════════════════════════════════════════════════════════════ */
    function collapseOthers(activeSection) {
        var widget = activeSection.closest('.nvl-widget-wrap');
        if (!widget) return;

        widget.querySelectorAll('.nvl-folder-section').forEach(function (s) {
            if (s === activeSection) return;
            var w = s.querySelector('.nvl-extras-wrap');
            if (!w) return;

            var expanded = w.getAttribute('aria-expanded') === 'true';
            if (expanded) {
                collapseSection(s, w);
            }
        });
    }

    /* ════════════════════════════════════════════════════════════════════════
       AUTO-SCROLL — bring the folder heading into view
       ════════════════════════════════════════════════════════════════════════ */
    function scrollToSection(section) {
        var heading = section.querySelector('.nvl-folder-heading');
        if (!heading) return;

        var rect   = heading.getBoundingClientRect();
        var margin = 24; // px gap from top of viewport

        if (rect.top < margin) {
            var scrollDest = window.scrollY + rect.top - margin;
            window.scrollTo({ top: scrollDest, behavior: 'smooth' });
        }
    }

    /* ════════════════════════════════════════════════════════════════════════
       EVENT: Show More / Less button click
       ════════════════════════════════════════════════════════════════════════ */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.nvl-show-more-btn');
        if (!btn) return;

        var section    = btn.closest('.nvl-folder-section');
        var extrasWrap = section && section.querySelector('.nvl-extras-wrap');
        if (!section || !extrasWrap) return;

        var state = getSectionState(section);

        if (state.isFullyOpen) {
            // Currently fully open → "Show Less" → collapse
            showLessSection(section, extrasWrap);
        } else {
            // Expand: first collapse all other sections
            collapseOthers(section);

            // Small delay so collapse animation starts before expand begins
            setTimeout(function () {
                expandSection(section, extrasWrap);
                // Auto-scroll into view after brief delay
                setTimeout(function () { scrollToSection(section); }, 100);
            }, 80);
        }
    });

    /* ════════════════════════════════════════════════════════════════════════
       EVENT: Card click → open lightbox
       ════════════════════════════════════════════════════════════════════════ */
    document.addEventListener('click', function (e) {
        var card = e.target.closest('.nvl-fe-card');
        if (!card) return;
        var embed = card.getAttribute('data-embed');
        if (embed) openLightbox(embed);
    });

    function openLightbox(embedUrl) {
        var lb = document.createElement('div');
        lb.className = 'nvl-lightbox';
        lb.innerHTML =
            '<div class="nvl-lightbox-inner">' +
                '<button class="nvl-lightbox-close" aria-label="Close">&times;</button>' +
                '<iframe src="' + embedUrl + '" allowfullscreen allow="autoplay; fullscreen; picture-in-picture"></iframe>' +
            '</div>';

        document.body.appendChild(lb);
        document.body.style.overflow = 'hidden';

        function close() {
            lb.remove();
            document.body.style.overflow = '';
            document.removeEventListener('keydown', onKey);
        }

        lb.querySelector('.nvl-lightbox-close').addEventListener('click', close);
        lb.addEventListener('click', function (ev) { if (ev.target === lb) close(); });
        function onKey(ev) { if (ev.key === 'Escape') close(); }
        document.addEventListener('keydown', onKey);
    }

    /* ════════════════════════════════════════════════════════════════════════
       INITIALISE — on DOM ready, restore saved state for each widget
       ════════════════════════════════════════════════════════════════════════ */
    function init() {
        document.querySelectorAll('.nvl-widget-wrap').forEach(function (widget) {
            var remembers = widget.dataset.remember === '1';

            widget.querySelectorAll('.nvl-folder-section').forEach(function (section) {
                var extrasWrap  = section.querySelector('.nvl-extras-wrap');
                var stateKey    = section.dataset.stateKey;

                if (!extrasWrap) return;

                if (!remembers && stateKey) {
                    // Feature is OFF — clear any stale localStorage from when it was enabled
                    try { localStorage.removeItem(STORAGE_PREFIX + stateKey); } catch (e) {}
                }

                if (remembers && stateKey) {
                    var saved = loadState(stateKey);
                    if (saved && saved.extrasShown > 0) {
                        setExtrasShown(section, saved.extrasShown);
                        extrasWrap.style.transition = 'none';
                        extrasWrap.style.maxHeight  = 'none';
                        var h = extrasWrap.scrollHeight;
                        extrasWrap.style.maxHeight  = h + 'px';
                        extrasWrap.setAttribute('aria-expanded', 'true');
                        setActive(section, true);
                        setTimeout(function () {
                            extrasWrap.style.transition = 'max-height ' + ANIM_MS + 'ms ease';
                        }, 50);
                    }
                }

                syncButton(section);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
