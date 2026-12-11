import { showToast } from './toast';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';
window.flatpickr = flatpickr;
window.flatpickrIndonesian = Indonesian;

import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index.js';
window.flatpickrMonthSelect = monthSelectPlugin;

import Chart from 'chart.js/auto';
window.Chart = Chart;

window.toast = showToast;

// Redirects queue their toast as session flash data; the destination page
// renders it as JSON so the toast appears after the page change, not before.
function showFlashToast() {
    const el = document.getElementById('flash-toast');

    if (!el) {
        return;
    }

    try {
        showToast(JSON.parse(el.textContent));
    } catch {
        // Ignore malformed payloads instead of breaking page scripts.
    }

    el.remove();
}

let notificationListenersRegistered = false;

function registerNotificationListeners() {
    if (notificationListenersRegistered || !window.Livewire?.on) {
        return notificationListenersRegistered;
    }

    notificationListenersRegistered = true;

    window.Livewire.on('toast', (event) => {
        const payload = Array.isArray(event) ? event[0] : event;

        if (payload) {
            showToast(payload);
        }
    });

    return true;
}

if (!registerNotificationListeners()) {
    document.addEventListener('livewire:init', registerNotificationListeners, { once: true });

    let attempts = 100;
    const waitForLivewire = () => {
        if (registerNotificationListeners() || attempts-- <= 0) {
            return;
        }
        window.setTimeout(waitForLivewire, 100);
    };
    window.setTimeout(waitForLivewire, 100);
}

// Format [data-rupiah] inputs in id-ID grouping (dot every 3 digits).
// Server handlers must parse values with App\Support\Rupiah::parse() before validating or saving.
function rupiahDigits(value) {
    return String(value ?? '').replace(/\D/g, '').slice(0, 15);
}

function formatRupiahValue(digits) {
    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function formatRupiahInput(el, notifyLivewire) {
    const digits = rupiahDigits(el.value);
    const caretDigits = rupiahDigits(el.value.slice(0, el.selectionStart ?? el.value.length)).length;
    const formatted = formatRupiahValue(digits);

    if (el.value === formatted) {
        return;
    }

    el.value = formatted;

    // Keep the caret following the digit instead of jumping to the end.
    if (el.type === 'text') {
        let seen = 0;
        let pos = formatted.length;
        for (let i = 0; i < formatted.length; i++) {
            if (/\d/.test(formatted[i])) {
                seen++;
            }
            if (seen >= caretDigits) {
                pos = i + 1;
                break;
            }
        }
        try {
            el.setSelectionRange(pos, pos);
        } catch {
            // Ignore: some input types reject setSelectionRange.
        }
    }

    if (notifyLivewire) {
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }
}

function formatRupiahScope(scope) {
    if (scope instanceof HTMLInputElement && scope.hasAttribute('data-rupiah')) {
        formatRupiahInput(scope, false);
    }
    scope.querySelectorAll('input[data-rupiah]').forEach((el) => formatRupiahInput(el, false));
}

function syncDateField(field) {
    if (!(field instanceof HTMLElement)) {
        return;
    }

    const raw = field.querySelector('input.flatpickr-input');
    const fp = raw?._flatpickr;
    const target = field.querySelector('button[id$="-button"]') || fp?.altInput || fp?.input || field.querySelector('input[id]');
    if (!target) {
        return;
    }

    if (fp?.altInput && raw.id && fp.altInput.id !== raw.id) {
        fp.altInput.id = raw.id;
        raw.removeAttribute('id');
    }

    if (fp?.altInput) {
        fp.altInput.removeAttribute('id');
        fp.altInput.classList.add('sr-only');
        fp.altInput.tabIndex = -1;
        fp.altInput.setAttribute('aria-hidden', 'true');
    }

    [fp?.input, fp?.altInput].forEach((input) => {
        if (!input) return;
        input.readOnly = true;
        input.classList.add('cursor-pointer');
    });

    const trigger = field.querySelector('button[id$="-button"]');
    if (trigger && fp && !fp._lfvSyncHooksInstalled) {
        fp._lfvSyncHooksInstalled = true;
        const syncValue = () => {
            const value = fp.altInput?.value || fp.input?.placeholder || '';
            const label = trigger.querySelector('[data-date-value]');
            if (label) label.textContent = value;
        };
        syncValue();
        fp.config.onValueUpdate = [...fp.config.onValueUpdate, syncValue];
        fp.config.onReady = [...fp.config.onReady, syncValue];
        fp.config.onOpen = [...fp.config.onOpen, () => trigger.setAttribute('aria-expanded', 'true')];
        fp.config.onClose = [...fp.config.onClose, () => trigger.setAttribute('aria-expanded', 'false')];
    }

    const invalid = field.dataset.invalid === 'true';
    const describedBy = field.dataset.describedBy || '';

    if (invalid) {
        target.setAttribute('aria-invalid', 'true');
    } else {
        target.removeAttribute('aria-invalid');
    }

    if (describedBy) {
        target.setAttribute('aria-describedby', describedBy);
    } else {
        target.removeAttribute('aria-describedby');
    }
}

function syncDateFields(scope) {
    if (!(scope instanceof HTMLElement)) {
        return;
    }

    // A single field without a mounted picker (or mid-morph) must not abort the
    // whole pass: the morph hook runs after every Livewire update, and a thrown
    // error there leaves the remaining fields — and the component — out of sync.
    const safelySync = (field) => {
        try {
            syncDateField(field);
        } catch (error) {
            console.error('Date field sync failed', error);
        }
    };

    if (scope.matches('[data-date-field]')) {
        safelySync(scope);
    }

    scope.querySelectorAll('[data-date-field]').forEach(safelySync);
}

window.syncDateField = syncDateField;

// "Today" as flatpickr compares dates: a Date with the time zeroed, so
// maxDate never rejects today itself (flatpickr truncates its own values).
function flatpickrToday() {
    const now = new Date();
    now.setHours(0, 0, 0, 0);

    return now;
}

// A picker may never be opened past today, whatever the server sent as the
// initial value. Clamp the value too, so a stale/hand-edited URL cannot keep
// a future period selected.
function clampToToday(value, isMonth) {
    if (!value) {
        return value;
    }

    const today = flatpickrToday();
    const current = isMonth ? today.getFullYear() * 12 + today.getMonth() : today;

    let parsed;
    if (isMonth) {
        const match = /^(\d{4})-(\d{2})$/.exec(String(value));
        if (!match) {
            return value;
        }
        parsed = Number(match[1]) * 12 + (Number(match[2]) - 1);
    } else {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value));
        if (!match) {
            return value;
        }
        parsed = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
        parsed.setHours(0, 0, 0, 0);
    }

    if (isMonth ? parsed > current : parsed.getTime() > current.getTime()) {
        return isMonth
            ? `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`
            : `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
    }

    return value;
}

// flatpickr's monthSelect plugin ignores onYearChange and skips year checks
// when toggling .selected, so future months and nav state must be resynced.
function syncMonthSelectState(fp) {
    const maxDate = fp.config.maxDate;
    const months = fp.rContainer?.querySelectorAll('.flatpickr-monthSelect-month');
    if (!maxDate || !months?.length) {
        return;
    }

    const today = flatpickrToday();
    const maxYear = maxDate.getFullYear();
    const maxMonth = maxDate.getMonth();
    const selected = fp.selectedDates[0];

    months.forEach((el, index) => {
        const disabled = fp.currentYear > maxYear || (fp.currentYear === maxYear && index > maxMonth);
        el.dateObj = new Date(fp.currentYear, index, 1);
        el.classList.toggle('flatpickr-disabled', disabled);
        el.classList.toggle('today', fp.currentYear === today.getFullYear() && index === today.getMonth());
        el.classList.toggle('selected', Boolean(selected && selected.getFullYear() === fp.currentYear && selected.getMonth() === index));

        if (disabled) {
            el.setAttribute('aria-disabled', 'true');
            el.removeAttribute('tabindex');
            if (document.activeElement === el) {
                el.blur();
            }
        } else {
            el.removeAttribute('aria-disabled');
            el.tabIndex = -1;
        }
    });

    fp.nextMonthNav?.classList.toggle('flatpickr-disabled', fp.currentYear >= maxYear);
    if (fp.currentYearElement) {
        fp.currentYearElement.max = String(maxYear);
        if (Number(fp.currentYearElement.value) > maxYear) {
            fp.currentYearElement.value = String(fp.currentYear);
        }
    }
}

window.lfvMountDatePicker = function (input, field, initialValue, options, onChange) {
    const isMonth = options.mode === 'month';
    const isWeek = options.mode === 'week';
    const valueFormat = isMonth ? 'Y-m' : 'Y-m-d';
    const maxToday = options.maxToday !== false;
    const startValue = maxToday ? clampToToday(initialValue, isMonth) : initialValue;

    // Monday-first week start, matching the server's week range.
    const weekStartOf = (date) => {
        const start = new Date(date);
        start.setHours(0, 0, 0, 0);
        start.setDate(start.getDate() - ((start.getDay() + 6) % 7));

        return start;
    };

    // A week block always spans its full Monday–Sunday, even when the tail is
    // still in the future and therefore not pickable.
    const weekEndOf = (start) => {
        const end = new Date(start);
        end.setDate(end.getDate() + 6);

        return end;
    };

    // flatpickr joins range labels with the locale separator, not the config one.
    const locale = isWeek
        ? Object.assign({}, window.flatpickrIndonesian, { rangeSeparator: ' – ' })
        : window.flatpickrIndonesian;

    const config = {
        locale,
        altInput: true,
        positionElement: field.querySelector('button[id$="-button"]') || input,
        altFormat: isMonth ? 'F Y' : isWeek ? 'd M Y' : 'd F Y',
        disableMobile: true,
        dateFormat: valueFormat,
        mode: isWeek ? 'range' : 'single',
        // Programmatic week blocks may end past maxDate; user clicks still can't.
        allowInvalidPreload: isWeek,
        // Keep the header as plain centred text: the native month dropdown cannot
        // follow the app's panel design, and the arrows already switch months.
        monthSelectorType: 'static',
        onChange: (selectedDates, _dateStr, instance) => {
            if (selectedDates.length === 0) {
                onChange('');
                return;
            }

            let picked = selectedDates[0];

            if (isWeek) {
                picked = weekStartOf(picked);
                // Select the whole week so the calendar shows the block that the
                // filter reports, then hand only its Monday to Livewire.
                instance.setDate([picked, weekEndOf(picked)], false, valueFormat);
                instance.close();
                // setDate skips onValueUpdate, so refresh the button label here
                // instead of leaving the clicked day on screen.
                const label = field.querySelector('[data-date-value]');
                if (label && instance.altInput) {
                    label.textContent = instance.altInput.value;
                }
            }

            onChange(window.flatpickr.formatDate(picked, valueFormat));
        },
        onDayCreate: (_dateObj, _dateStr, instance, dayEl) => {
            if (! isWeek || ! dayEl.dateObj) return;
            const [start, end] = instance.selectedDates;
            if (! start || ! end) return;
            // flatpickr skips the range classes on disabled days, so the future
            // tail of the running week needs them added by hand.
            const time = dayEl.dateObj.getTime();
            if (time === start.getTime()) dayEl.classList.add('startRange');
            if (time === end.getTime()) dayEl.classList.add('endRange');
            if (time >= start.getTime() && time <= end.getTime()) {
                dayEl.classList.add('inRange');
            }
        },
    };

    if (isMonth && window.flatpickrMonthSelect) {
        config.plugins = [new window.flatpickrMonthSelect({
            shorthand: false,
            dateFormat: 'Y-m',
            altFormat: 'F Y',
            theme: 'light',
        })];
    }

    if (maxToday) {
        const today = flatpickrToday();
        config.maxDate = isMonth
            ? new Date(today.getFullYear(), today.getMonth() + 1, 0)
            : today;
    }

    if (isMonth && maxToday) {
        const deferSync = (_selectedDates, _dateStr, instance) => {
            queueMicrotask(() => syncMonthSelectState(instance));
        };
        config.onReady = [deferSync];
        config.onOpen = [(_selectedDates, _dateStr, instance) => syncMonthSelectState(instance)];
        config.onYearChange = [deferSync];
        config.onValueUpdate = [deferSync];
    }

    const fp = window.flatpickr(input, config);

    // Filter fields are pick-only: the visible field must not accept typing, and
    // the pointer (not an I-beam) signals that clicking opens the panel.
    [fp.altInput, fp.input].forEach((el) => {
        if (!el) return;
        el.readOnly = true;
        el.classList.add('cursor-pointer');
    });

    if (startValue) {
        if (isWeek) {
            const start = fp.parseDate(startValue, valueFormat);
            fp.setDate([start, weekEndOf(start)], false, valueFormat);
        } else {
            fp.setDate(startValue, false, valueFormat);
        }
    }

    if (isMonth && maxToday) {
        syncMonthSelectState(fp);
        if (fp.currentYearElement) {
            const clampYearInput = () => {
                if (fp.currentYearElement.value.length >= 4 && Number(fp.currentYearElement.value) > fp.config.maxDate.getFullYear()) {
                    fp.currentYearElement.value = String(fp.currentYear);
                }
            };
            fp._bind(fp.currentYearElement, ['input', 'change', 'blur'], clampYearInput);
        }
    }

    syncDateField(field);

    return fp;
};

document.addEventListener('input', (event) => {
    const el = event.target;
    if (el instanceof HTMLInputElement && el.hasAttribute('data-rupiah')) {
        formatRupiahInput(el, true);
    }
});

document.addEventListener('DOMContentLoaded', () => {
    formatRupiahScope(document);
    syncDateFields(document);
    showFlashToast();
});
document.addEventListener('livewire:navigated', () => {
    formatRupiahScope(document);
    syncDateFields(document);
    showFlashToast();
});

let morphHooked = false;
function registerMorphHook() {
    if (morphHooked || !window.Livewire?.hook) {
        return false;
    }
    morphHooked = true;

    window.Livewire.hook('morphed', ({ el }) => {
        if (el instanceof HTMLElement) {
            formatRupiahScope(el);
            syncDateFields(el);
        }
    });

    return true;
}

document.addEventListener('livewire:init', registerMorphHook);
if (!registerMorphHook()) {
    let attempts = 100;
    const poll = () => {
        if (!registerMorphHook() && attempts-- > 0) {
            setTimeout(poll, 100);
        }
    };
    setTimeout(poll, 100);
}

window.dispatchEvent(new Event('lfv:ready'));
