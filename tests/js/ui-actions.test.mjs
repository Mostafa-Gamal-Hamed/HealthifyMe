import test from 'node:test';
import assert from 'node:assert/strict';

const handlers = new Map();
let queries = {}, ids = {}, opened = [], calls = [], allow = true;
class Element {
    constructor(matches = {}) {
        this.matches = matches;
        this.dataset = {};
        this.style = {};
        this.attributes = {};
        this.hidden = false;
    }
    closest(selector) { return this.matches[selector] ?? null; }
    querySelector(selector) { return this.matches[selector] ?? null; }
    contains(target) { return target === this || Object.values(this.matches).includes(target); }
    setAttribute(name, value) { this.attributes[name] = value; }
    getAttribute(name) { return this.attributes[name]; }
}
class HTMLInputElement extends Element {}
class HTMLFormElement extends Element {}
class HTMLDialogElement extends Element {
    open = false;
    showModal() { this.open = true; }
    close() { this.open = false; }
}
Object.assign(globalThis, {Element, HTMLInputElement, HTMLFormElement, HTMLDialogElement});
globalThis.document = {
    addEventListener: (name, fn) => handlers.set(name, fn),
    querySelectorAll: (selector) => queries[selector] ?? [],
    getElementById: (id) => ids[id] ?? null,
    createElement: () => ({ click() { opened.push([this.href, this.target, this.rel]); } }),
};
globalThis.window = {
    confirm: () => allow,
    confirmStatusChange: (...args) => calls.push(['status', ...args]),
    confirmDelete: () => calls.push(['delete']),
    previewImage: input => calls.push(['preview', input]),
    previewNewImage: input => calls.push(['replace', input]),
    location: { origin: 'http://localhost' },
};
await import('../../public/js/ui-actions.js');
await import('../../public/js/safe-render.js');
function event(type, target) {
    const result = { target, prevented: false, stopped: false,
        preventDefault() { this.prevented = true; },
        stopImmediatePropagation() { this.stopped = true; } };
    handlers.get(type)(result);
    return result;
}
function reset() { queries = {}; ids = {}; opened = []; calls = []; allow = true; }

test('non-element targets and cancelled confirmations are safe', () => {
    reset();
    assert.equal(event('click', {}).prevented, false);
    const action = new Element();
    action.dataset.confirmClick = 'Confirm';
    allow = false;
    const result = event('click', new Element({'[data-confirm-click]': action}));
    assert.equal(result.prevented, true);
    assert.equal(result.stopped, true);
    allow = true;
    assert.equal(event('click', new Element({'[data-confirm-click]': action})).prevented, false);
});

test('status action accepts only positive safe integer IDs and allowlisted states', () => {
    reset();
    const action = new Element();
    const target = new Element({'[data-status-id][data-new-status]': action});
    for (const [id, state] of [['0', 'active'], ['1.5', 'inactive'], ['2', 'admin'], ['abc', 'active']]) {
        action.dataset = {statusId: id, newStatus: state};
        assert.equal(event('click', target).prevented, true);
    }
    assert.deepEqual(calls, []);
    action.dataset = {statusId: '42', newStatus: 'inactive'};
    event('click', target);
    assert.deepEqual(calls, [['status', 42, 'inactive']]);
    event('click', new Element({'[data-confirm-delete]': action}));
    assert.deepEqual(calls.at(-1), ['delete']);
});

test('preview only opens same-origin public storage links', () => {
    reset();
    const action = new Element();
    const target = new Element({'[data-open-image]': action});
    for (const url of ['https://example.test/storage/a.png', 'javascript:void(0)', '/admin', 'http://[bad']) {
        action.dataset.openImage = url;
        event('click', target);
    }
    assert.deepEqual(opened, []);
    action.dataset.openImage = '/storage/images/example.png';
    event('click', target);
    assert.deepEqual(opened, [['/storage/images/example.png', '_blank', 'noopener noreferrer']]);
});

test('remove and replacement image controls work', () => {
    reset();
    const remove = new Element(), image = new Element();
    remove.parentElement = new Element({'img': image});
    ids.remove_image = {value: '0'};
    event('click', new Element({'[data-remove-image]': remove}));
    assert.equal(ids.remove_image.value, '1');
    assert.equal(image.style.opacity, '0.5');
    event('change', {});
    const input = new HTMLInputElement();
    input.dataset.imagePreview = 'new';
    event('change', input);
    input.dataset.imagePreview = 'replacement';
    event('change', input);
    assert.deepEqual(calls, [['preview', input], ['replace', input]]);
});

test('dropdown and mobile navigation toggle and update aria state', () => {
    reset();
    const button = new Element(), panel = new Element(), trigger = new Element();
    panel.hidden = true;
    const dropdown = new Element({'[data-dropdown-panel]': panel, '[data-dropdown-trigger] button': button, trigger});
    queries['[data-dropdown]'] = [dropdown, new Element()];
    event('click', new Element({'[data-dropdown-trigger]': trigger}));
    assert.equal(panel.hidden, false);
    assert.equal(button.attributes['aria-expanded'], 'true');
    event('click', new Element());
    assert.equal(panel.hidden, true);
    const toggle = new Element();
    toggle.attributes['aria-controls'] = 'nav';
    let hidden = true;
    ids.nav = {classList: {toggle() { hidden = !hidden; return hidden; }}};
    const target = new Element({'[data-mobile-toggle]': toggle});
    event('click', target);
    assert.equal(toggle.attributes['aria-expanded'], 'true');
    event('click', target);
    assert.equal(toggle.attributes['aria-expanded'], 'false');
});

test('account dialog opens and closes', () => {
    reset();
    const dialog = new HTMLDialogElement();
    ids.dialog = dialog;
    const open = new Element(), close = new Element({'dialog': dialog});
    open.dataset.openDialog = 'dialog';
    event('click', new Element({'[data-open-dialog]': open}));
    assert.equal(dialog.open, true);
    event('click', new Element({'[data-close-dialog]': close}));
    assert.equal(dialog.open, false);
});

test('form confirmation prevents rejected submission', () => {
    reset();
    const form = new HTMLFormElement();
    form.dataset.confirmSubmit = 'Confirm';
    allow = false;
    assert.equal(event('submit', form).prevented, true);
    allow = true;
    assert.equal(event('submit', form).prevented, false);
    assert.equal(event('submit', new Element()).prevented, false);
});

test('initialization opens validation dialog, dismisses notice and sets accessibility state', () => {
    reset();
    const dialog = new HTMLDialogElement(), notice = new Element(), button = new Element();
    queries['dialog[data-initial-open]'] = [dialog];
    queries['[data-auto-dismiss]'] = [notice];
    queries['[data-dropdown-trigger] button'] = [button];
    const timer = globalThis.setTimeout;
    globalThis.setTimeout = fn => fn();
    try { handlers.get('DOMContentLoaded')(); } finally { globalThis.setTimeout = timer; }
    assert.equal(dialog.open, true);
    assert.equal(notice.hidden, true);
    assert.equal(button.attributes['aria-expanded'], 'false');
});

test('HTML rendering helper encodes both quote types and markup', () => {
    assert.equal(window.escapeHtml(`<img src="x" onerror='x'>&`), '&lt;img src=&quot;x&quot; onerror=&#39;x&#39;&gt;&amp;');
    assert.equal(window.escapeHtml(null), '');
    assert.equal(window.escapeHtml(12), '12');
});
