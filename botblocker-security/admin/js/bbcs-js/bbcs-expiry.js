(function (config) {
    'use strict';

    const minute = 60 * 1000;
    const day = 24 * 60 * minute;
    const selector = 'input[type="datetime-local"][name="expires"]';
    const fixed = /^([+-])(\d\d):(\d\d)$/.exec(config.siteZone);
    const fixedOffset = fixed ? parseOffset(fixed) : null;
    const siteFormat = fixed ? null : formatter(config.siteZone);
    const browserFormat = formatter();
    const browserZone = browserFormat.resolvedOptions().timeZone;
    const siteZone = siteFormat ? siteFormat.resolvedOptions().timeZone : (fixedOffset === 0 ? 'UTC' : null);
    const sameZone = siteZone === browserZone;
    const hints = new WeakMap();
    const loadedAt = performance.now();
    let hintId = 0;

    function parseOffset(match) {
        return (match[1] === '-' ? -1 : 1) * (Number(match[2]) * 60 + Number(match[3])) * minute;
    }

    function formatter(timeZone) {
        return new Intl.DateTimeFormat('en-GB', {
            timeZone,
            year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
        });
    }

    function wallTime(format, instant) {
        if (!format) {
            return instant + fixedOffset;
        }

        const parts = {};
        for (const part of format.formatToParts(instant)) {
            parts[part.type] = part.value;
        }
        return Date.parse(`${parts.year.padStart(4, '0')}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}:${parts.second}Z`);
    }

    function offsetAt(format, instant) {
        if (!format) {
            return fixedOffset;
        }
        return wallTime(format, instant) - Math.floor(instant / 1000) * 1000;
    }

    function siteNow() {
        return Number(config.siteNow) * 1000 + performance.now() - loadedAt;
    }

    function siteInstant(wall) {
        const initialOffset = offsetAt(siteFormat, wall);
        const candidate = wall - initialOffset;
        const actualOffset = offsetAt(siteFormat, candidate);
        const corrected = wall - actualOffset;
        if (offsetAt(siteFormat, corrected) === actualOffset) {
            return corrected;
        }
        return Math.max(candidate, corrected);
    }

    function offsetLabel(offset) {
        const minutes = Math.round(Math.abs(offset) / minute);
        if (!minutes) {
            return 'UTC';
        }
        const sign = offset < 0 ? '-' : '+';
        const remainder = minutes % 60;
        return `UTC${sign}${Math.floor(minutes / 60)}${remainder ? ':' + String(remainder).padStart(2, '0') : ''}`;
    }

    function zoneLabel(zone, offset) {
        const label = offsetLabel(offset);
        return !zone || zone === 'UTC' ? label : zone + ', ' + label;
    }

    function stamp(format, instant) {
        return new Date(wallTime(format, instant)).toISOString().slice(0, 16).replace('T', ' ');
    }

    function lineValue(format, instant, zone, hasDate) {
        const label = zoneLabel(zone, offsetAt(format, instant));
        if (!hasDate) {
            return label;
        }
        return stamp(format, instant) + ' (' + label + ')';
    }

    function appendLine(hint, message, text) {
        if (hint.hasChildNodes()) {
            hint.append(document.createElement('br'));
        }
        for (const part of message.split(/(%1\$s)/)) {
            if (part === '%1$s') {
                const value = document.createElement('bdi');
                value.dir = 'ltr';
                value.textContent = text;
                hint.append(value);
            } else {
                hint.append(part);
            }
        }
    }

    function update(input) {
        let hint = hints.get(input);
        if (!hint) {
            hint = document.createElement('p');
            hint.className = 'description bbcs-expiry-hint';
            hint.dir = 'auto';
            hint.id = 'bbcs-expiry-hint-' + (++hintId);
            const description = input.getAttribute('aria-describedby');
            input.setAttribute('aria-describedby', description ? description + ' ' + hint.id : hint.id);
            input.after(hint);
            hints.set(input, hint);
            input.addEventListener('input', () => update(input));
        }

        const wall = input.value ? Date.parse(input.value + 'Z') : NaN;
        const hasDate = Number.isFinite(wall);
        let instant = siteNow();
        if (hasDate) {
            instant = siteInstant(wall);
        }
        let siteLabelZone = config.siteZone;
        if (fixed || siteZone === 'UTC') {
            siteLabelZone = null;
        }

        hint.textContent = '';
        appendLine(hint, config.site, lineValue(siteFormat, instant, siteLabelZone, hasDate));
        if (!sameZone) {
            appendLine(hint, config.browser, lineValue(browserFormat, instant, browserZone, hasDate));
        }
    }

    function prefill(input) {
        const tomorrow = wallTime(siteFormat, siteNow()) + day;
        const normalized = wallTime(siteFormat, siteInstant(tomorrow));
        input.value = new Date(normalized).toISOString().slice(0, 16);
        update(input);
    }

    function initialize() {
        document.querySelectorAll(selector).forEach((input) => {
            if (input.hasAttribute('data-bbcs-expiry-default')) {
                prefill(input);
                input.form.addEventListener('reset', () => setTimeout(() => prefill(input), 0));
            } else {
                update(input);
            }
        });
    }

    window.bbcsExpiry = { prefill, update };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})(window.bbcsExpiryL10n);
