/*
 * Пробни сајт Гимназије Зајечар: мени на телефону, филтери који се шаљу сами
 * и увећање фотографија у галерији. Сајт ради и без овог фајла.
 */
(function () {
    'use strict';

    // Мени на мањим екранима: дугме „Мени“ отвара и затвара списак.
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('glavni-meni');

    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = toggle.getAttribute('aria-expanded') === 'true';

            toggle.setAttribute('aria-expanded', String(!open));
            nav.classList.toggle('is-open', !open);
        });
    }

    // Филтери: избор у падајућој листи одмах приказује резултате.
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) {
                select.form.submit();
            }
        });
    });

    // Галерија: клик на фотографију је увећава, стрелице листају.
    var links = Array.prototype.slice.call(document.querySelectorAll('a[data-lightbox]'));

    if (links.length === 0 || typeof HTMLDialogElement !== 'function') {
        return;
    }

    var dialog = document.createElement('dialog');
    dialog.className = 'lightbox';
    dialog.setAttribute('aria-label', 'Увећана фотографија');
    dialog.innerHTML =
        '<figure class="lightbox-figure"><img alt=""><figcaption></figcaption></figure>' +
        '<button type="button" class="lightbox-close">Затвори</button>' +
        '<button type="button" class="lightbox-prev" aria-label="Претходна фотографија">‹</button>' +
        '<button type="button" class="lightbox-next" aria-label="Следећа фотографија">›</button>';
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

    prev.addEventListener('click', function () {
        show(index - 1);
    });

    next.addEventListener('click', function () {
        show(index + 1);
    });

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
