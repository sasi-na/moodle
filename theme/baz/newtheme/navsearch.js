/**
 * "Go to" search for the top-bar search box (all pages, every Navigation option).
 *
 * Typing shows the matching places -- Moodle pages, Site administration pages
 * and courses -- and Enter opens the best match directly (e.g. "themes" opens
 * Site administration > Appearance > Themes). Arrow keys choose another match;
 * if nothing matches well, Enter falls back to the normal search results page.
 * "/" anywhere on the page puts the cursor in the search box.
 *
 * Index: theme/baz/navsearch.php (only what the signed-in person may open).
 *
 * @package   theme_baz
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';
    if (window.__bazNavSearch) {
        return;
    }
    window.__bazNavSearch = true;

    var cfg = window.M && M.cfg ? M.cfg : null;
    if (!cfg || !cfg.wwwroot) {
        return;
    }
    var MAX = 8;
    var index = null;
    var loading = null;
    var box = null;
    var input = null;
    var results = [];
    var active = -1;

    /** Search forms we take over: the top bar / header search and Moodle's own admin + course search forms. */
    function isSearchInput(el) {
        if (!el || el.tagName !== 'INPUT' || el.classList.contains('nv-launcher-filter')) {
            return false;
        }
        // The student dashboard search has its own course suggestions (studentdashboard.js).
        if (el.closest && el.closest('[data-suggest]')) {
            return false;
        }
        var f = el.form;
        if (!f) {
            return false;
        }
        var a = f.getAttribute('action') || '';
        return /\/admin\/search\.php/.test(a) || /\/course\/search\.php/.test(a) ||
            f.classList.contains('nt-search') || f.getAttribute('role') === 'search';
    }

    function norm(s) {
        s = String(s || '').toLowerCase();
        if (s.normalize) {
            s = s.normalize('NFD').replace(/[̀-ͯ]/g, '');
        }
        return s.replace(/\s+/g, ' ').trim();
    }

    function load() {
        if (index) {
            return Promise.resolve(index);
        }
        if (loading) {
            return loading;
        }
        var key = 'bazNavSearch:' + (cfg.sesskey || '') + ':' + (cfg.themerev || '');
        try {
            var c = sessionStorage.getItem(key);
            if (c) {
                index = prepare(JSON.parse(c));
                return Promise.resolve(index);
            }
        } catch (e) {
            // Storage unavailable: just fetch.
        }
        loading = fetch(cfg.wwwroot + '/theme/baz/navsearch.php?rev=' + encodeURIComponent(cfg.themerev || ''), {
            credentials: 'same-origin'
        }).then(function(r) {
            return r.ok ? r.json() : {items: []};
        }).then(function(j) {
            var items = (j && j.items) || [];
            try {
                sessionStorage.setItem(key, JSON.stringify(items));
            } catch (e) {
                // Too big or unavailable: keep it in memory only.
            }
            index = prepare(items);
            return index;
        }).catch(function() {
            loading = null;
            return [];
        });
        return loading;
    }

    function prepare(items) {
        var seen = {};
        var out = [];
        items.forEach(function(it) {
            var id = it.u + '|' + it.n;
            if (seen[id]) {
                return;
            }
            seen[id] = 1;
            it.nn = norm(it.n);
            it.hay = norm(it.n + ' ' + it.g + ' ' + (it.k || '') + ' ' + String(it.k || '').replace(/_/g, ' '));
            it.kk = ' ' + norm(String(it.k || '').replace(/_/g, ' ')) + ' ';
            out.push(it);
        });
        return out;
    }

    var KIND = {page: 30, admin: 20, category: 10, course: 0};

    function score(it, q, words) {
        var s = 0;
        if (it.nn === q) {
            s = 1000;
        } else if (it.nn.indexOf(q) === 0) {
            s = 800;
        } else if (it.kk.indexOf(' ' + q + ' ') !== -1) {
            s = 700;
        } else if ((' ' + it.nn).indexOf(' ' + q) !== -1) {
            s = 600;
        } else if (it.nn.indexOf(q) !== -1) {
            s = 400;
        } else {
            for (var i = 0; i < words.length; i++) {
                if (it.hay.indexOf(words[i]) === -1) {
                    return 0;
                }
            }
            s = 200;
        }
        return s + (KIND[it.t] || 0) - Math.min(it.nn.length, 60) / 10;
    }

    function find(q) {
        q = norm(q);
        if (!q || !index) {
            return [];
        }
        var words = q.split(' ');
        var scored = [];
        for (var i = 0; i < index.length; i++) {
            var s = score(index[i], q, words);
            if (s > 0) {
                scored.push({s: s, it: index[i]});
            }
        }
        scored.sort(function(a, b) {
            return b.s - a.s;
        });
        return scored.slice(0, MAX);
    }

    function esc(s) {
        return String(s).replace(/[&<>"]/g, function(c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c];
        });
    }

    function mark(name, q) {
        var i = norm(name).indexOf(norm(q));
        if (!q || i < 0 || norm(name).length !== name.length) {
            return esc(name);
        }
        return esc(name.slice(0, i)) + '<mark>' + esc(name.slice(i, i + q.length)) + '</mark>' +
            esc(name.slice(i + q.length));
    }

    function ensureBox() {
        if (box) {
            return box;
        }
        var st = document.createElement('style');
        st.textContent =
            '.bz-ns{position:fixed;z-index:100000;background:#fff;color:#0f1f3d;border:1px solid #dfe3ea;' +
            'border-radius:12px;box-shadow:0 12px 32px rgba(15,31,61,.18);padding:6px;max-height:70vh;overflow:auto;' +
            'font-size:14px;display:none}' +
            '.bz-ns a{display:block;padding:8px 10px;border-radius:8px;color:inherit;text-decoration:none;line-height:1.3}' +
            '.bz-ns a.on,.bz-ns a:hover{background:#fff4dc}' +
            '.bz-ns .n{font-weight:600}.bz-ns mark{background:none;color:#c27c00;padding:0}' +
            '.bz-ns .g{font-size:12px;color:#6b7690;margin-top:2px}' +
            '.bz-ns .t{float:right;font-size:11px;color:#6b7690;text-transform:uppercase;letter-spacing:.03em;margin-left:8px}' +
            '.bz-ns .all{border-top:1px solid #eef0f4;margin-top:4px;color:#3b4a6b;font-size:13px}' +
            '.bz-ns .none{padding:10px;color:#6b7690}' +
            'body.theme-dark .bz-ns{background:#1c2436;color:#e8ecf4;border-color:#2e3850}' +
            'body.theme-dark .bz-ns a.on,body.theme-dark .bz-ns a:hover{background:#2a3550}' +
            'body.theme-dark .bz-ns .g,body.theme-dark .bz-ns .t{color:#9aa6c0}';
        document.head.appendChild(st);
        box = document.createElement('div');
        box.className = 'bz-ns';
        box.setAttribute('role', 'listbox');
        box.addEventListener('mousedown', function(e) {
            e.preventDefault(); // Keep focus in the input.
        });
        box.addEventListener('mousemove', function(e) {
            var a = e.target.closest('a[data-i]');
            if (a) {
                setActive(+a.getAttribute('data-i'));
            }
        });
        document.body.appendChild(box);
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);
        return box;
    }

    function place() {
        if (!box || !input || box.style.display === 'none') {
            return;
        }
        var r = input.getBoundingClientRect();
        var w = Math.max(r.width, 360);
        var left = Math.min(r.left, window.innerWidth - w - 8);
        box.style.left = Math.max(8, left) + 'px';
        box.style.top = (r.bottom + 6) + 'px';
        box.style.width = w + 'px';
    }

    function kindLabel(t) {
        return {page: 'Page', admin: 'Setting', category: 'Section', course: 'Course'}[t] || '';
    }

    function render(q) {
        ensureBox();
        var h = '';
        results.forEach(function(r, i) {
            var it = r.it;
            h += '<a href="' + esc(it.u) + '" data-i="' + i + '" role="option"' + (i === active ? ' class="on"' : '') + '>' +
                '<span class="t">' + kindLabel(it.t) + '</span><div class="n">' + mark(it.n, q) + '</div>' +
                (it.g ? '<div class="g">' + esc(it.g) + '</div>' : '') + '</a>';
        });
        if (!results.length) {
            h += '<div class="none">No page found. Press Enter to search.</div>';
        } else {
            h += '<a href="#" data-all="1" class="all">See all results for “' + esc(q) + '”</a>';
        }
        box.innerHTML = h;
        var all = box.querySelector('[data-all]');
        if (all) {
            all.addEventListener('click', function(e) {
                e.preventDefault();
                submitNormal();
            });
        }
        box.style.display = 'block';
        place();
    }

    function hide() {
        if (box) {
            box.style.display = 'none';
        }
        active = -1;
    }

    function setActive(i) {
        active = i;
        if (!box) {
            return;
        }
        var links = box.querySelectorAll('a[data-i]');
        for (var k = 0; k < links.length; k++) {
            links[k].classList.toggle('on', k === i);
        }
        if (links[i] && links[i].scrollIntoView) {
            links[i].scrollIntoView({block: 'nearest'});
        }
    }

    function update() {
        var q = input ? input.value : '';
        if (!norm(q)) {
            results = [];
            hide();
            return;
        }
        load().then(function() {
            if (!input || input.value !== q) {
                return;
            }
            results = find(q);
            active = results.length ? 0 : -1;
            render(q);
        });
    }

    function go(it) {
        hide();
        window.location.href = it.u;
    }

    function submitNormal() {
        if (!input || !input.form) {
            return;
        }
        var f = input.form;
        f.__bzPass = true;
        hide();
        if (f.requestSubmit) {
            f.requestSubmit();
        } else {
            f.submit();
        }
    }

    document.addEventListener('focusin', function(e) {
        if (isSearchInput(e.target)) {
            input = e.target;
            load();
            if (input.value) {
                update();
            }
        }
    });

    document.addEventListener('input', function(e) {
        if (isSearchInput(e.target)) {
            input = e.target;
            update();
        }
    });

    document.addEventListener('focusout', function(e) {
        if (e.target === input) {
            setTimeout(hide, 150);
        }
    });

    document.addEventListener('keydown', function(e) {
        // "/" puts the cursor in the search box (unless already typing somewhere).
        if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
            var t = e.target;
            var typing = t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName));
            if (!typing) {
                var all = document.querySelectorAll('form input[type="text"], form input[type="search"]');
                for (var i = 0; i < all.length; i++) {
                    if (isSearchInput(all[i]) && all[i].offsetParent !== null) {
                        e.preventDefault();
                        all[i].focus();
                        return;
                    }
                }
            }
            return;
        }
        if (e.target !== input || !box || box.style.display === 'none') {
            return;
        }
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActive(Math.min(active + 1, results.length - 1));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActive(Math.max(active - 1, 0));
        } else if (e.key === 'Escape') {
            hide();
        }
    });

    // Enter: open the highlighted / best match; otherwise the normal results page.
    document.addEventListener('submit', function(e) {
        var f = e.target;
        if (f.__bzPass) {
            f.__bzPass = false;
            return;
        }
        var el = input && input.form === f ? input : null;
        if (!el) {
            var c = f.querySelector('input[type="text"], input[type="search"]');
            el = isSearchInput(c) ? c : null;
        }
        if (!el || !norm(el.value)) {
            return;
        }
        input = el;
        if (!index) {
            // Index not loaded yet: wait briefly for it, then decide.
            e.preventDefault();
            load().then(function() {
                results = find(el.value);
                if (results.length) {
                    go(results[0].it);
                } else {
                    submitNormal();
                }
            });
            return;
        }
        if (active >= 0 && results[active] && box && box.style.display !== 'none') {
            e.preventDefault();
            go(results[active].it);
            return;
        }
        var list = find(el.value);
        if (list[0] && list[0].s >= 190) {
            e.preventDefault();
            go(list[0].it);
        }
    }, true);
})();
