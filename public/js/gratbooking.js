(() => {
    // Terminauswahl ohne Neuladen: Links im Buchungsbereich (Monat, Tag, Uhrzeit, Umbuchen, Absagen) laden nur den
    // Bereich neu und ersetzen ihn. Die Adresse wird mitgeführt (Zurück/Neuladen funktionieren). Ohne JavaScript
    // bleiben es normale Links.
    const selector = '.gb[id^="gb-"]';
    const busyClass = 'is-loading';

    const focusTarget = (container, kind) => {
        const target = {
            month: '.gb-month__title',
            day: '.gb-times__title',
            time: '.gb-form__title',
        }[kind];

        return (target && container.querySelector(target)) || container.querySelector('h2, h3, .gb-summary, .gb-done');
    };

    const kindOf = (link) => {
        if (link.matches('.gb-month__nav')) {
            return 'month';
        }

        if (link.matches('.gb-day')) {
            return 'day';
        }

        if (link.matches('.gb-time')) {
            return 'time';
        }

        return 'other';
    };

    // Eingaben im Formular (Name, Auswahl-Buttons …) beim Wechsel von Tag oder Uhrzeit mitnehmen
    const snapshot = (container) => {
        const form = container.querySelector('.gb-form');

        return form ? [...form.elements].filter((el) => el.name && !['hidden', 'submit', 'button'].includes(el.type)).map((el) => ({ name: el.name, type: el.type, value: el.value, checked: el.checked })) : [];
    };

    const restore = (container, state) => {
        const form = container.querySelector('.gb-form');

        if (!form || !state.length) {
            return;
        }

        for (const item of state) {
            const fields = [...form.elements].filter((el) => el.name === item.name);

            if ('checkbox' === item.type || 'radio' === item.type) {
                const field = fields.find((el) => el.value === item.value);

                if (field) {
                    field.checked = item.checked;
                    field.dataset.gbWas = item.checked ? '1' : '';
                }
            } else if (fields[0]) {
                fields[0].value = item.value;
            }
        }
    };

    const swap = async (container, url, kind, push) => {
        container.classList.add(busyClass);
        container.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fresh = doc.getElementById(container.id);

            if (!fresh) {
                throw new Error('missing');
            }

            const state = snapshot(container);
            container.replaceWith(fresh);
            restore(fresh, state);

            // Formularfeld: alte Meldung („Termin vergeben“) gilt für die neue Auswahl nicht mehr
            fresh.closest('.gb-slot__body')?.querySelector(':scope > .error')?.remove();

            if (push) {
                history.pushState({ gb: fresh.id }, '', url);
                shown = address();
            }

            const heading = focusTarget(fresh, kind);

            if (heading) {
                heading.setAttribute('tabindex', '-1');
                heading.focus({ preventScroll: true });

                // Nur scrollen, wenn der neue Inhalt außerhalb des Fensters liegt (z. B. das Formular nach der Uhrzeit)
                const rect = heading.getBoundingClientRect();

                if (rect.top < 0 || rect.bottom > window.innerHeight) {
                    heading.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                }
            }
        } catch {
            window.location.href = url;
        }
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest(`${selector} a[href]`);

        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target) {
            return;
        }

        const url = new URL(link.href, window.location.href);
        const container = link.closest(selector);

        // Nur Links auf dieselbe Seite (Kalender, Umbuchen, Absagen) – Zoom-Link usw. bleiben normal
        if (url.origin !== window.location.origin || url.pathname !== window.location.pathname) {
            return;
        }

        event.preventDefault();
        url.hash = '';
        swap(container, url.toString(), kindOf(link), true);
    });

    // Auswahl-Buttons mit einer Antwort: zweiter Klick hebt die Wahl auf
    document.addEventListener('click', (event) => {
        const input = event.target.closest(`${selector} .gb-chips--choice input[type="radio"]`);

        if (!input) {
            return;
        }

        if ('1' === input.dataset.gbWas) {
            input.checked = false;
        }

        for (const radio of input.form.querySelectorAll(`input[name="${CSS.escape(input.name)}"]`)) {
            radio.dataset.gbWas = radio.checked ? '1' : '';
        }
    });

    // Pflichtfelder: ruhiger Hinweis am Feld statt der Browser-Meldung; der Server prüft trotzdem
    const message = (form, input) => {
        if ('checkbox' === input.type) {
            return 'consent' === input.name ? form.dataset.gbConsent : form.dataset.gbPrivacy;
        }

        return '' !== input.value.trim() && 'email' === input.type ? form.dataset.gbEmail : form.dataset.gbRequired;
    };

    const invalid = (input) => ('checkbox' === input.type ? !input.checked : '' === input.value.trim() || !input.checkValidity());

    const mark = (form, input, on) => {
        const widget = input.closest('.widget');

        if (!widget) {
            return;
        }

        widget.querySelectorAll(':scope > .error, :scope > p.error').forEach((el) => el.remove());
        widget.classList.toggle('error', on);
        input.toggleAttribute('aria-invalid', on);

        if (on) {
            const hint = document.createElement('p');
            hint.className = 'error';
            hint.textContent = message(form, input);
            const label = widget.querySelector(':scope > label');
            label ? label.after(hint) : widget.prepend(hint);
        }
    };

    document.addEventListener('submit', (event) => {
        const form = event.target.closest(`${selector} .gb-form`);

        if (!form) {
            return;
        }

        let first = null;

        for (const input of form.querySelectorAll('[required]')) {
            const bad = invalid(input);
            mark(form, input, bad);
            first ??= bad ? input : null;
        }

        if (first) {
            event.preventDefault();
            first.focus();
        }
    });

    document.addEventListener('change', (event) => {
        const input = event.target.closest(`${selector} .gb-form [required]`);

        if (input && input.closest('.widget.error') && !invalid(input)) {
            mark(input.form, input, false);
        }
    });

    // Sprunglinks lösen auch popstate aus: nur neu laden, wenn sich die Auswahl in der Adresse geändert hat
    const address = () => window.location.pathname + window.location.search;
    let shown = address();

    window.addEventListener('popstate', () => {
        const container = document.querySelector(selector);

        if (container && address() !== shown) {
            shown = address();
            swap(container, window.location.href, 'other', false);
        }
    });

    // Formularfeld „Terminauswahl“: Der Absende-Knopf heißt mit Termin anders als ohne
    const syncSubmit = (slot) => {
        const button = slot.closest('form')?.querySelector('button[type="submit"], input[type="submit"]');

        if (!button) {
            return;
        }

        const key = 'INPUT' === button.tagName ? 'value' : 'textContent';
        button.dataset.gbDefault ??= button[key];
        button[key] = slot.querySelector('.gb-choice input[value="skip"]:checked') ? button.dataset.gbDefault : slot.dataset.gbSubmit;
    };

    const syncAll = () => document.querySelectorAll('.gb-slot').forEach(syncSubmit);

    // Links auf eine der beiden Karten (z. B. „Termin buchen“ im Kopfbild: #termin) wählen sie gleich aus
    const choose = (hash) => {
        const input = hash.length > 1 && document.getElementById(decodeURIComponent(hash.slice(1)))?.querySelector(':scope.gb-choice__item > input');

        if (input) {
            input.checked = true;
            syncAll();
        }
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href*="#"]');

        if (link && link.origin === window.location.origin && link.pathname === window.location.pathname) {
            choose(link.hash);
        }
    });

    document.addEventListener('change', (event) => {
        if (event.target.closest('.gb-choice')) {
            syncAll();
        }
    });

    // Contao ersetzt das Formular nach dem Absenden: Knopf abgleichen und Bestätigung oder Fehler ins Bild holen
    document.addEventListener('ajax-form-onload', (event) => {
        const { form } = event.detail;

        if (!form.querySelector('.gb-slot')) {
            return;
        }

        const parent = form.parentElement;

        setTimeout(() => {
            syncAll();
            const done = parent.querySelector('.gb-done');

            // Die gebuchte Zeit nicht in der Adresse stehen lassen
            if (done) {
                history.replaceState(null, '', window.location.pathname);
                shown = address();
            }

            const target = done ?? parent.querySelector('.error') ?? parent;
            const rect = target.getBoundingClientRect();

            if (rect.top < 0 || rect.bottom > window.innerHeight) {
                target.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            }
        });
    });

    syncAll();
    choose(window.location.hash);
})();
