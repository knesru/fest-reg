(function (window) {
    'use strict';

    var STORAGE_KEY = 'fest_reg_contact_draft';
    var FIELD_IDS = ['name_owner', 'town_auto', 'name_club', 'phone_owner', 'email_owner'];
    var TTL_WEEK_MS = 7 * 24 * 60 * 60 * 1000;
    var FLASH_CLASS = 'fest-contact-prefill-flash';

    function now() {
        return Date.now();
    }

    function readRaw() {
        try {
            var raw = window.sessionStorage.getItem(STORAGE_KEY);
            if (!raw) {
                return null;
            }
            return JSON.parse(raw);
        } catch (e) {
            return null;
        }
    }

    function writeRaw(draft) {
        try {
            window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
        } catch (e) {
            /* ignore quota / private mode */
        }
    }

    function isAlive(draft) {
        return !!(draft && typeof draft.expiresAt === 'number' && draft.expiresAt > now());
    }

    function emptyData() {
        return {
            name_owner: '',
            town_auto: '',
            name_club: '',
            phone_owner: '',
            email_owner: ''
        };
    }

    function readFieldValue(id) {
        var el = document.getElementById(id);
        if (!el) {
            return '';
        }
        return String(el.value || '').trim();
    }

    function collectFromForm() {
        var data = emptyData();
        FIELD_IDS.forEach(function (id) {
            data[id] = readFieldValue(id);
        });
        return data;
    }

    function flash(el) {
        el.classList.remove(FLASH_CLASS);
        // restart animation if class already applied
        void el.offsetWidth;
        el.classList.add(FLASH_CLASS);
        window.setTimeout(function () {
            el.classList.remove(FLASH_CLASS);
        }, 800);
    }

    function saveFromForm() {
        writeRaw({
            v: 1,
            expiresAt: now() + TTL_WEEK_MS,
            use: false,
            data: collectFromForm()
        });
    }

    function extendToWeek() {
        var draft = readRaw();
        if (!isAlive(draft)) {
            return;
        }
        draft.expiresAt = now() + TTL_WEEK_MS;
        writeRaw(draft);
    }

    function markUse() {
        var draft = readRaw();
        if (!isAlive(draft)) {
            return false;
        }
        draft.use = true;
        writeRaw(draft);
        return true;
    }

    function applyToForm() {
        var draft = readRaw();
        if (!isAlive(draft) || !draft.use) {
            return;
        }
        var data = draft.data || {};
        FIELD_IDS.forEach(function (id) {
            var el = document.getElementById(id);
            if (!el || el.disabled || el.readOnly) {
                return;
            }
            var current = String(el.value || '').trim();
            if (current !== '') {
                return;
            }
            var next = String(data[id] || '').trim();
            if (next === '') {
                return;
            }
            el.value = next;
            flash(el);
            try {
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            } catch (e) {
                /* older browsers */
            }
        });
    }

    function bindSaveOnSubmit(form) {
        if (!form) {
            return;
        }
        form.addEventListener('submit', function () {
            saveFromForm();
        });
    }

    function bindAnotherCarLink(link) {
        if (!link) {
            return;
        }
        link.addEventListener('click', function () {
            markUse();
        });
    }

    function boot(options) {
        options = options || {};
        if (options.extend) {
            extendToWeek();
        }
        if (options.apply) {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', applyToForm);
            } else {
                applyToForm();
            }
        }
        if (options.saveForm) {
            bindSaveOnSubmit(
                typeof options.saveForm === 'string'
                    ? document.querySelector(options.saveForm)
                    : options.saveForm
            );
        }
        if (options.anotherCarLink) {
            bindAnotherCarLink(
                typeof options.anotherCarLink === 'string'
                    ? document.querySelector(options.anotherCarLink)
                    : options.anotherCarLink
            );
        }
    }

    window.FestRegContactDraft = {
        saveFromForm: saveFromForm,
        extendToWeek: extendToWeek,
        markUse: markUse,
        applyToForm: applyToForm,
        boot: boot
    };
})(window);
