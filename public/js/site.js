/*
 * Сајт Гимназије Зајечар: падајући мени, мени на телефону, банер са
 * издвојеним чланцима, филтери који се шаљу сами и увећање фотографија.
 * Без овог фајла сајт и даље ради: падајући мени се отвара прелазом мишем
 * или тастером Tab, мени на телефону преко адресе #meni, филтери дугметом.
 */
(function () {
    'use strict';

    // ---------- Падајући мени и претрага у заглављу ----------
    var toggles = Array.prototype.slice.call(document.querySelectorAll('[data-dropdown]'));

    function panelOf(toggle) {
        return document.getElementById(toggle.getAttribute('aria-controls'));
    }

    function closeDropdowns(except) {
        toggles.forEach(function (toggle) {
            if (toggle === except) {
                return;
            }

            toggle.setAttribute('aria-expanded', 'false');
            panelOf(toggle).classList.remove('open');
        });
    }

    toggles.forEach(function (toggle) {
        toggle.addEventListener('click', function (event) {
            event.stopPropagation();

            var open = toggle.getAttribute('aria-expanded') !== 'true';
            var panel = panelOf(toggle);

            closeDropdowns(toggle);
            toggle.setAttribute('aria-expanded', String(open));
            panel.classList.toggle('open', open);

            // Претрага: курсор одмах у поље.
            var input = open ? panel.querySelector('input') : null;

            if (input) {
                input.focus();
            }
        });
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.dropdown')) {
            closeDropdowns();
        }
    });

    // Мени се затвара и када фокус (тастер Tab) изађе из њега.
    document.addEventListener('focusin', function (event) {
        toggles.forEach(function (toggle) {
            var item = toggle.parentElement;

            if (toggle.getAttribute('aria-expanded') === 'true' && !item.contains(event.target)) {
                closeDropdowns();
            }
        });
    });

    // ---------- Заглавље: мени који не стане у ред прелази у фиоку ----------
    // На широком екрану мени може да не стане ако су слова већа него што је
    // предвиђено (зум прегледача, подешена најмања величина слова). Тада се
    // уместо преклапања приказује дугме „Мени“, као на таблету.
    var header = document.querySelector('.site-header');

    function fitHeader() {
        if (!header) {
            return;
        }

        var wrap = header.querySelector('.wrap');
        var brand = header.querySelector('.brand');
        var nav = header.querySelector('.main-nav');
        var actions = header.querySelector('.header-actions');

        header.classList.remove('nav-collapsed');

        if (!wrap || !brand || !nav || !actions || getComputedStyle(nav).display === 'none') {
            return;
        }

        var style = getComputedStyle(wrap);
        var gap = parseFloat(style.columnGap) || 0;
        var available = wrap.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
        var needed = brand.offsetWidth + nav.scrollWidth + actions.offsetWidth + 2 * gap;

        header.classList.toggle('nav-collapsed', needed > available);
    }

    fitHeader();
    window.addEventListener('resize', fitHeader);

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(fitHeader);
    }

    // ---------- Мени на телефону ----------
    var drawer = document.getElementById('meni');
    var menuOpen = document.getElementById('menuOpen');

    function setDrawer(open) {
        if (!drawer || !menuOpen) {
            return;
        }

        drawer.classList.toggle('open', open);
        menuOpen.setAttribute('aria-expanded', String(open));
        document.body.classList.toggle('drawer-open', open);

        // Адреса #meni (мени без JavaScript-а) се брише да мени не остане отворен.
        if (!open && window.location.hash === '#meni') {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }

        (open ? drawer.querySelector('.drawer-head [data-close]') : menuOpen).focus();
    }

    if (drawer && menuOpen) {
        menuOpen.addEventListener('click', function (event) {
            event.preventDefault();
            setDrawer(true);
        });

        drawer.querySelectorAll('[data-close]').forEach(function (element) {
            element.addEventListener('click', function (event) {
                event.preventDefault();
                setDrawer(false);
            });
        });

        // Линк ка делу исте странице затвара мени.
        drawer.querySelectorAll('.drawer-body a[href*="#"]').forEach(function (link) {
            link.addEventListener('click', function () {
                setDrawer(false);
            });
        });

        // Фокус остаје у менију док је отворен.
        drawer.addEventListener('keydown', function (event) {
            if (event.key !== 'Tab' || !drawer.classList.contains('open')) {
                return;
            }

            var focusable = Array.prototype.filter.call(
                drawer.querySelectorAll('.drawer-panel a[href], .drawer-panel button, .drawer-panel input, .drawer-panel summary'),
                function (element) { return element.offsetParent !== null; }
            );
            var first = focusable[0];
            var last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        var openToggle = toggles.filter(function (toggle) {
            return toggle.getAttribute('aria-expanded') === 'true';
        })[0];

        if (openToggle) {
            closeDropdowns();
            openToggle.focus();
        }

        if (drawer && drawer.classList.contains('open')) {
            setDrawer(false);
        }
    });

    // ---------- Банер са издвојеним чланцима (без аутоматског листања) ----------
    document.querySelectorAll('[data-banner]').forEach(function (banner) {
        var slides = Array.prototype.slice.call(banner.querySelectorAll('.slide'));
        var dots = Array.prototype.slice.call(banner.querySelectorAll('.banner-dots button'));
        var current = 0;

        if (slides.length < 2) {
            return;
        }

        function show(index) {
            current = (index + slides.length) % slides.length;

            slides.forEach(function (slide, n) {
                slide.classList.toggle('active', n === current);
            });

            dots.forEach(function (dot, n) {
                dot.setAttribute('aria-selected', String(n === current));
            });
        }

        dots.forEach(function (dot, n) {
            dot.addEventListener('click', function () { show(n); });
        });

        var prev = banner.querySelector('[data-banner-prev]');
        var next = banner.querySelector('[data-banner-next]');

        if (prev) {
            prev.addEventListener('click', function () { show(current - 1); });
        }

        if (next) {
            next.addEventListener('click', function () { show(current + 1); });
        }
    });

    // ---------- Филтери: избор у листи одмах приказује резултате ----------
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () {
            // Нова категорија: поткатегорија претходне више не важи.
            var clears = select.getAttribute('data-clears');
            var dependent = clears ? document.getElementById(clears) : null;

            if (dependent) {
                dependent.value = '';
                dependent.disabled = true;
            }

            if (select.form) {
                select.form.submit();
            }
        });
    });

    // ---------- Галерија: клик на фотографију је увећава, стрелице листају ----------
    var links = Array.prototype.slice.call(document.querySelectorAll('a[data-lightbox]'));

    if (links.length === 0 || typeof HTMLDialogElement !== 'function') {
        return;
    }

    function icon(name) {
        return '<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-' + name + '"/></svg>';
    }

    var dialog = document.createElement('dialog');
    dialog.className = 'lightbox';
    dialog.setAttribute('aria-label', 'Увећана фотографија');
    dialog.innerHTML =
        '<figure class="lightbox-figure"><img alt=""><figcaption></figcaption></figure>' +
        '<button type="button" class="lightbox-close" aria-label="Затвори">' + icon('close') + '</button>' +
        '<button type="button" class="lightbox-prev" aria-label="Претходна фотографија">' + icon('arrow-left') + '</button>' +
        '<button type="button" class="lightbox-next" aria-label="Следећа фотографија">' + icon('arrow') + '</button>';
    document.body.appendChild(dialog);

    var image = dialog.querySelector('img');
    var caption = dialog.querySelector('figcaption');
    var prev = dialog.querySelector('.lightbox-prev');
    var next = dialog.querySelector('.lightbox-next');
    var index = 0;

    if (links.length === 1) {
        prev.hidden = true;
        next.hidden = true;
    }

    function show(newIndex) {
        index = (newIndex + links.length) % links.length;
        image.src = links[index].href;
        image.alt = links[index].querySelector('img') ? links[index].querySelector('img').alt : '';
        caption.textContent = 'Фотографија ' + (index + 1) + ' од ' + links.length;
    }

    links.forEach(function (link, i) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            show(i);
            dialog.showModal();
        });
    });

    dialog.querySelector('.lightbox-close').addEventListener('click', function () {
        dialog.close();
    });

    prev.addEventListener('click', function () { show(index - 1); });
    next.addEventListener('click', function () { show(index + 1); });

    dialog.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') {
            show(index - 1);
        } else if (event.key === 'ArrowRight') {
            show(index + 1);
        }
    });

    // Клик поред фотографије затвара увећање.
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog || event.target.classList.contains('lightbox-figure')) {
            dialog.close();
        }
    });
})();
