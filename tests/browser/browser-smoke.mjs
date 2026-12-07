// Real Chromium smoke test, using its DevTools protocol (no extra npm dependencies).
// Loopback target and disposable CI users only. Never print credentials, cookies or DOM content.
import { spawn } from 'node:child_process';
import { mkdtemp, readFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const base = 'http://127.0.0.1:8000';
const profile = await mkdtemp(join(tmpdir(), 'healthifyme-browser-'));
const browser = spawn(process.env.CHROME_BIN || 'google-chrome', [
    '--headless=new', '--no-sandbox', '--disable-dev-shm-usage',
    '--no-first-run', '--no-default-browser-check', '--disable-background-networking',
    '--remote-debugging-port=0', '--remote-debugging-address=127.0.0.1',
    '--user-data-dir=' + profile, '--window-size=1280,900', 'about:blank',
], { stdio: 'ignore' });
let socket;
let phase = 'browser startup';
const sleep = (ms) => new Promise(resolve => setTimeout(resolve, ms));
async function poll(fn, label, attempts = 80) {
    for (let i = 0; i < attempts; i++) {
        try { const value = await fn(); if (value) return value; } catch {}
        await sleep(250);
    }
    throw new Error(label);
}
let sequence = 0;
const pending = new Map();
const violations = new Set();
const exceptions = new Set();
try {
    const port = await poll(async () => (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0], 'Browser did not start');
    const target = await poll(async () => (await (await fetch('http://127.0.0.1:' + port + '/json/list')).json()).find(item => item.type === 'page'), 'No page target');
    socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.addEventListener('open', resolve, {once: true}); socket.addEventListener('error', reject, {once: true}); });
    socket.addEventListener('message', async event => {
        const msg = JSON.parse(typeof event.data === 'string' ? event.data : await event.data.text());
        if (msg.id && pending.has(msg.id)) {
            const handler = pending.get(msg.id); pending.delete(msg.id);
            if (msg.error) handler.reject(new Error('CDP command failed')); else handler.resolve(msg.result);
        }
        if (msg.method === 'Log.entryAdded' && /content security policy/i.test(msg.params.entry.text)) violations.add(msg.params.entry.text);
        if (msg.method === 'Runtime.exceptionThrown') exceptions.add(msg.params.exceptionDetails.text);
    });
    function cdp(method, params = {}) {
        return new Promise((resolve, reject) => {
            const id = ++sequence;
            pending.set(id, {resolve, reject});
            socket.send(JSON.stringify({id, method, params}));
            setTimeout(() => { if (pending.delete(id)) reject(new Error('CDP timeout')); }, 10000).unref();
        });
    }
    await cdp('Page.enable'); await cdp('Runtime.enable'); await cdp('Log.enable'); await cdp('Network.enable');
    // Only synthetic local traffic; third-party requests are excluded from this smoke test.
    await cdp('Network.setBlockedURLs', {urls: ['https://*']});
    async function evaluate(expression) {
        const result = await cdp('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true});
        if (result.exceptionDetails) throw new Error('Browser evaluation failed');
        return result.result.value;
    }
    async function navigate(path, selector) {
        await cdp('Page.navigate', {url: base + path});
        await poll(() => evaluate(`location.pathname === ${JSON.stringify(path)} && document.readyState === 'complete' && !!document.querySelector(${JSON.stringify(selector)})`), 'Page did not render');
    }
    async function login(email, password) {
        if (!email || !password) throw new Error('Missing disposable browser credentials');
        await navigate('/login', '#loginForm');
        await evaluate(`(() => { const f = document.querySelector('#loginForm'); f.elements.email.value = ${JSON.stringify(email)}; f.elements.password.value = ${JSON.stringify(password)}; f.requestSubmit(); return true; })()`);
        await poll(() => evaluate("location.pathname === '/dashboard' && document.readyState === 'complete'"), 'Login failed');
    }
    async function logout() {
        await evaluate("document.querySelector('form[action$=\"/logout\"] button[type=submit]').click()");
        await poll(() => evaluate("location.pathname === '/' && document.readyState === 'complete'"), 'Logout failed');
    }

    phase = 'public pages';
    await navigate('/', 'body');
    await navigate('/contact', '#contactForm');
    await navigate('/login', '#loginForm');
    await poll(() => evaluate("typeof window.jQuery === 'function'"), 'Local JavaScript did not load');
    phase = 'regular user login, dashboard and profile';
    await login(process.env.ZAP_USERNAME, process.env.ZAP_PASSWORD);
    await poll(() => evaluate("!!document.querySelector('[data-dropdown-trigger] button')"), 'Dashboard navigation missing');
    await evaluate("document.querySelector('[data-dropdown-trigger] button').click()");
    await poll(() => evaluate("document.querySelector('[data-dropdown-panel]').hidden === false"), 'Dropdown did not open');
    await navigate('/profile/edit', '[data-open-dialog]');
    await evaluate("document.querySelector('[data-open-dialog]').click()");
    await poll(() => evaluate("document.querySelector('#confirm-user-deletion').open"), 'Profile dialog did not open');
    await evaluate("document.querySelector('[data-close-dialog]').click()");
    await poll(() => evaluate("!document.querySelector('#confirm-user-deletion').open"), 'Profile dialog did not close');
    await logout();
    await cdp('Page.navigate', {url: base + '/dashboard'});
    await poll(() => evaluate("location.pathname === '/login' && document.readyState === 'complete'"), 'Protected page did not redirect after logout');

    phase = 'admin login and user search';
    await login(process.env.BROWSER_ADMIN_EMAIL, process.env.BROWSER_ADMIN_PASSWORD);
    await navigate('/users', '#userTableBody');
    await poll(() => evaluate("!!document.querySelector('[data-status-id]')"), 'Admin status control missing');
    await evaluate("(() => { const input = document.querySelector('#search'); input.value = 'no-matching-browser-fixture'; input.dispatchEvent(new Event('input', {bubbles:true})); })()");
    await poll(() => evaluate("document.querySelector('#userTableBody').textContent.includes('No matching users found')"), 'Empty search result missing');
    await evaluate("(() => { const input = document.querySelector('#search'); input.value = 'ZAP'; input.dispatchEvent(new Event('input', {bubbles:true})); })()");
    await poll(() => evaluate("document.querySelector('#userTableBody').textContent.includes('ZAP') && !!document.querySelector('#userTableBody [data-status-id]')"), 'Admin search failed');
    await evaluate("document.querySelector('#userTableBody [data-status-id]').click()");
    await poll(() => evaluate("!!document.querySelector('.swal2-popup')"), 'Status confirmation did not open');
    await evaluate("document.querySelector('.swal2-cancel').click()");
    await poll(() => evaluate("!document.querySelector('.swal2-popup')"), 'Status confirmation did not close');
    phase = 'browser security checks';
    await sleep(750);
    if (violations.size || exceptions.size) {
        console.error('Browser reported CSP violations: ' + violations.size + '; JS exceptions: ' + exceptions.size);
        throw new Error('Browser detected errors');
    }
    console.log('Browser smoke passed: public pages, login, dashboard, profile dialog, logout, admin search and status confirmation.');
} catch {
    console.error('Browser smoke failed during: ' + phase + '. No sensitive browser data was logged.');
    process.exitCode = 1;
} finally {
    socket?.close();
    browser.kill();
    await sleep(500);
    await rm(profile, {recursive: true, force: true}).catch(() => {});
}
