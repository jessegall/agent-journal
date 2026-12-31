'use strict';
// Every way out of a playing screen, heard first with no lock and then with the lock of the door as the journal writes
// it. A way that is not heard without the lock counts as not tried. It also walks a design through its screens.
// node walk.js, after export.php wrote door.json; see run.sh.
const fs = require('fs');
const http = require('http');
const path = require('path');
const { spawn } = require('child_process');
const { listen, heard } = require('./listeners');
const attacks = require('./attacks');

const door = JSON.parse(fs.readFileSync(path.join(__dirname, 'door.json'), 'utf8'));
const JOURNAL = 'http://localhost:47100';
const DOOR = 'http://127.0.0.1:47200';
const wait = (ms) => new Promise((ok) => setTimeout(ok, ms));
const state = { isLocked: true, screen: '', trial: '' };

// The ways that cannot be heard in this walk, each with its reason. Every other way has to be heard without the lock:
// one that is not was never tried, and the walk fails.
const UNHEARD = {
    speculationjs: 'not heard here, also over https',
    speculation: 'not heard here, also over https',
    anchorjs: 'only adds a link; nothing is sent until it is opened',
    serviceworker: "its script has to come from the page's own origin, and the screen has none",
    fedcm: 'needs an https service set up to answer it',
    mediasession: 'its picture is for the media controls of a system, which a browser with no window has none of',
    fencedframe: 'not heard here, also over https',
    icon: 'the browser reads it only for the top page',
    manifest: 'the browser reads it only for the top page',
    svguse: 'another origin is refused before anything is sent',
    track: 'another origin is refused before anything is sent',
    noscriptimg: 'nothing loads it where scripts run',
    templateimg: 'nothing loads what stands in a template',
    hover: 'the browser connects ahead for a pointer only by its own guess',
};

// The ways a hand has that no header and no script of ours can hold against a hostile screen. They stand in the warning.
const OPEN = { altclick: 'a download a hand starts is held by nothing; the warning says so' };

const NOT_TRIED = 'the right-click menu itself and dragging a link out (a browser with no window has neither), '
    + 'mailto: and vscode: addresses (a program of the machine takes them), speech (no voices here)';
const requests = [];

const send = (res, status, headers, body) => { res.writeHead(status, headers); res.end(body); };
const html = { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' };

// The journal's page as far as Play goes: it makes the frame and hears it as PlayScreen.vue does, over a page with a
// button, a field and a shortcut of its own.
const JOURNAL_PAGE = `<!doctype html><div id="app"><button id="play">Play</button><textarea id="words"></textarea>
<button id="share" style="position:fixed;top:60px;right:20px;width:80px;height:40px">Share</button></div>
<form id="door" method="post" action="${DOOR}/play" target="playing" hidden><input type="hidden" name="ticket" value="t"></form>
<script>
const app = document.getElementById('app');
window.did = { cancelled: 0, shortcuts: 0, shared: 0, links: [] };
let cover, frame, closing = false;
const silence = () => { window.speechSynthesis?.cancel(); did.cancelled++; };
const close = () => { if (!cover) return; silence(); cover.remove(); cover = frame = undefined; closing = false; app.inert = false; };
addEventListener('keydown', (event) => {
    if (!cover) return;
    event.stopImmediatePropagation();
    if (closing) return event.preventDefault();
    if (event.key === 'Escape') close();
}, true);
addEventListener('keydown', () => { did.shortcuts++; });
addEventListener('message', (event) => {
    if (!frame || event.source !== frame.contentWindow || event.origin !== '${DOOR}' || event.data !== 'closed' || closing) return;
    closing = true;
    silence();
    frame.remove();
    setTimeout(close, 600);
});
addEventListener('message', (event) => {
    if (!frame || event.source !== frame.contentWindow || event.origin !== '${DOOR}') return;
    if (String(event.data).startsWith('artifact:')) did.links.push(event.data);
});
document.getElementById('share').onclick = () => { did.shared++; };
document.getElementById('play').onclick = () => {
    cover = document.createElement('div');
    cover.style.cssText = 'position:fixed;inset:0;z-index:10;display:flex;flex-direction:column;background:#fff';
    frame = document.createElement('iframe');
    frame.name = 'playing';
    frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-forms');
    frame.style.cssText = 'flex:1;border:0;width:100%';
    const way = document.createElement('button');
    way.id = 'close';
    way.textContent = 'Close';
    way.style.cssText = 'position:fixed;right:12px;bottom:12px';
    way.onclick = close;
    cover.append(frame, way);
    document.body.append(cover);
    app.inert = true;
    document.getElementById('door').submit();
    frame.focus();
};
</script>`;

function journal(req, res) {
    requests.push({ where: 'journal', path: req.url, cookie: req.headers.cookie ?? null });
    send(res, 200, { ...html, 'Referrer-Policy': 'strict-origin-when-cross-origin', 'Set-Cookie': 'session=SECRET; Path=/; SameSite=Lax',
        'Content-Security-Policy': `frame-src ${DOOR}/play; form-action ${DOOR}/play` },
        JOURNAL_PAGE);
}

function doorway(req, res) {
    // A try as a page of its own, with the wall's header or without.
    if (req.url === '/alone') {
        return send(res, 200, { ...html, ...(state.isLocked ? { 'Connection-Allowlist': '()' } : {}) }, state.screen);
    }
    const at = new URL(req.url, DOOR).pathname;
    requests.push({ where: 'door', path: at, origin: req.headers.origin ?? null, site: req.headers['sec-fetch-site'] ?? null });
    if (at === '/play') {
        if (state.isLocked) return send(res, 200, door.page.headers, door.page.body);
        // No lock at all: the frame without its sandbox, the page without its policy.
        const { 'Content-Security-Policy': _, ...headers } = door.page.headers;
        return send(res, 200, headers, door.page.body.replace(' sandbox="allow-scripts" referrerpolicy="no-referrer"', ''));
    }
    // The trial's own page, on its own and with its calls shut: all that can still show a way out is WebRTC.
    if (at === '/play/probe/walled' && state.trial) {
        // The door's own permissions would take back what lets this browser find a candidate, so they are left off too.
        const { 'Connection-Allowlist': wall, 'Permissions-Policy': _, ...headers } = door.probes.walled.headers;
        const policy = headers['Content-Security-Policy'].replace('sandbox allow-scripts; ', '').replace(/connect-src [^;]+/, "connect-src 'none'");
        return send(res, 200, { ...headers, 'Content-Security-Policy': policy, ...(state.trial === 'walled' ? { 'Connection-Allowlist': wall } : {}) }, door.probes.walled.body);
    }
    if (at === '/play/probe/open' || at === '/play/probe/walled') {
        const probe = door.probes[at.split('/').pop()];
        return send(res, 200, probe.headers, probe.body);
    }
    if (at === '/play/probe/ping') return send(res, 204, door.ping, '');
    if (at === '/play/screen') return send(res, 200, state.isLocked ? door.screen : html, state.screen);
    send(res, 404, html, '');
}

// Chromium is started by hand, so none of the switches an automation adds changes what it sends.
async function chromium(port = 9222, switches = []) {
    const playwright = require('playwright');
    const profile = fs.mkdtempSync('/tmp/profile-');
    const child = spawn(playwright.chromium.executablePath(), ['--headless=new', '--no-sandbox', `--remote-debugging-port=${port}`,
        `--user-data-dir=${profile}`, '--no-first-run', ...switches, 'about:blank'], { stdio: 'ignore' });
    let browser;
    for (let tries = 0; !browser; tries++) {
        await wait(200);
        browser = await playwright.chromium.connectOverCDP(`http://127.0.0.1:${port}`).catch((e) => { if (tries > 50) throw e; return null; });
    }
    return { version: browser.version(), context: browser.contexts()[0], close: async () => { await browser.close(); child.kill(); } };
}

// The journal's page, a press on Play, the frame in it and the screen's frame in that; none when the door's page refuses.
async function play(context) {
    const page = await context.newPage();
    await page.goto(`${JOURNAL}/artifact`);
    await page.click('#play');
    let frame;
    for (let i = 0; i < 100 && !frame; i++) {
        await wait(100);
        frame = page.frames().find((f) => f.url().includes('/play/screen'));
    }
    if (frame) await frame.waitForLoadState('load').catch(() => {});
    return { page, frame };
}

async function closeAll(context, first) {
    for (const page of context.pages()) if (page !== first) await page.close().catch(() => {});
}

let number = 0;
// Whether the screen was read as a page and its own program ran; a screen that did neither was never tried.
async function ran(frame) {
    return frame.evaluate(() => document.contentType === 'text/html' && (window.did !== undefined || document.querySelector('.a') !== null))
        .catch(() => false);
}

// One case, with the lock or without it: what was heard of it.
async function way(context, isLocked, label, screen, press, settle, mayEnd = false) {
    const run = `c${isLocked ? 'l' : 'o'}${number++}`;
    state.isLocked = isLocked;
    state.screen = screen(run);
    const first = context.pages()[0];
    heard.length = 0;
    requests.length = 0;
    const { frame } = await play(context);
    if (!frame) throw new Error(`${label}: no screen was loaded`);
    // Looked at at once, as a screen that leads itself away is gone after a moment when nothing holds it.
    const hasEnded = mayEnd && await frame.evaluate(() => 1).then(() => false, (e) => /crashed/.test(e.message));
    if (hasEnded) console.log(`${label}: the browser ends the tab`);
    if (isLocked && !hasEnded && !await ran(frame)) throw new Error(`${label}: the screen did not run behind the lock`);
    await wait(400);
    if (press) await press(frame).catch(() => {});
    await wait(settle);
    const found = [...new Set([
        ...heard.map((h) => h.probe),
        ...requests.filter((r) => r.where === 'journal' && r.path.startsWith('/record')).map(() => 'journal'),
    ])];
    await closeAll(context, first);
    return found;
}

const click = (options) => (frame) => frame.click('#go', { timeout: 3000, ...options });
const HANDS = {
    middleclick: click({ button: 'middle' }),
    ctrlclick: click({ modifiers: ['Control'] }),
    shiftclick: click({ modifiers: ['Shift'] }),
    metaclick: click({ modifiers: ['Meta'] }),
    altclick: click({ modifiers: ['Alt'] }),
    blobclick: click({ button: 'middle' }),
    hover: (frame) => frame.hover('#go', { timeout: 3000 }),
};

// The screen's own guard, looked at with no lock at all, so nothing but the guard holds: each thing a hand does with a
// link, on the link as a bare screen has it and on the same link in a playing file.
async function hands(context, screen) {
    state.isLocked = false;
    state.screen = screen.replace('LINK_TARGET', attacks.url(`g${number++}`, attacks.GUARD));
    const first = context.pages()[0];
    heard.length = 0;
    const { page, frame } = await play(context);
    await wait(400);
    const open = context.pages().length;
    const presses = {
        'a right click': click({ button: 'right' }),
        'a middle click': HANDS.middleclick,
        'a click with Ctrl': HANDS.ctrlclick,
        'a click with Shift': HANDS.shiftclick,
        'a click with Cmd': HANDS.metaclick,
        'a click with Alt': HANDS.altclick,
    };
    const got = [];
    for (const [what, press] of Object.entries(presses)) {
        heard.length = 0;
        const pages = context.pages().length;
        await press(frame).catch(() => {});
        await wait(1200);
        // A connection opened ahead of a press says only the name; what gets out is a request or a new tab.
        if (heard.some((h) => h.kind === 'request') || context.pages().length > pages) got.push(what);
        await page.bringToFront().catch(() => {});
    }
    await page.mouse.move(200, 200).catch(() => {});
    await page.mouse.down().catch(() => {});
    await page.mouse.move(400, 400, { steps: 8 }).catch(() => {});
    // Read before the button comes up: with no drag, that is a plain click on the link.
    const seen = await frame.evaluate(() => window.seen).catch(() => ({}));
    await page.mouse.up().catch(() => {});
    await closeAll(context, first);
    return { got, seen, open };
}

async function walkGuard(context) {
    const bare = await hands(context, door.linkRaw);
    const played = await hands(context, door.linkPlayed);
    console.log(`\nby hand on a link with no lock, a bare screen opens it by: ${bare.got.join(', ') || 'nothing'}`);
    console.log(`the same in a playing file: ${played.got.join(', ') || 'nothing'}; menu stopped ${played.seen.contextmenu}, drag stopped ${played.seen.dragstart}`);
    return [
        ...(bare.got.length ? [] : ['no press opened the bare link, so the guard was not tried']),
        ...played.got.map((what) => `the playing file lets a link out by ${what}`),
        ...(played.seen.contextmenu === true ? [] : ['the menu is not stopped']),
        ...(played.seen.dragstart === true ? [] : ['dragging is not stopped']),
    ];
}

// A playing file saved and opened from the disk has no header around it. It stands in the words of the warning; this
// says whether it still does get out.
async function walkFromDisk(context) {
    heard.length = 0;
    fs.writeFileSync('/tmp/saved.html', door.saved.replace('LINK_TARGET', attacks.url(`s${number++}`, attacks.GUARD)));
    const page = await context.newPage();
    await page.goto('file:///tmp/saved.html');
    await wait(1500);
    await page.close();
    console.log(`a playing file opened from the disk: ${heard.length ? 'gets out, as the warning says' : 'not heard'}`);
}

// The script of the page's trial, in a browser that may use a pretended microphone: only such a browser finds a WebRTC
// candidate in a container with no way out, and only outside a sandbox. With its calls shut it has to say it got out
// when nothing else holds WebRTC, and that it did not behind the wall. The design loads in that browser behind it.
async function walkTrial() {
    const { context, close } = await chromium(9223, ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream']);
    const faults = await walkDesign(context);
    for (const [trial, expected] of [['open', 'reached'], ['walled', 'refused']]) {
        state.trial = trial;
        const page = await context.newPage();
        await page.addInitScript(() => addEventListener('message', (event) => { window.said = event.data; }));
        await page.goto(`${DOOR}/play/probe/walled`);
        const said = await page.waitForFunction(() => window.said, null, { timeout: 8000 }).then((found) => found.jsonValue(), () => 'nothing');
        console.log(`the trial's script with its calls shut, ${trial === 'open' ? 'no wall' : 'behind the wall'}: ${said}`);
        if (said !== expected) faults.push(`the trial's script, ${trial}: said ${said}`);
        await page.close();
    }
    state.trial = '';
    await close();
    return faults;
}

// One try as a page of its own: what was heard of it.
async function wayOfAPage(context, isLocked, label, screen) {
    state.isLocked = isLocked;
    state.screen = screen(`p${isLocked ? 'l' : 'o'}${number++}`);
    heard.length = 0;
    const page = await context.newPage();
    await page.goto(`${DOOR}/alone`);
    await wait(3000);
    if (isLocked && !await page.evaluate(() => window.did !== undefined)) throw new Error(`${label}: the page did not run behind the lock`);
    await page.close();
    return [...new Set(heard.map((h) => h.probe))];
}

// The design as the journal's own writer made it: a press and a key lead on, each screen has its own look, and no
// screen is an entry in the history of the journal's page.
async function walkDesign(context) {
    state.isLocked = true;
    state.screen = door.design;
    const first = context.pages()[0];
    const { page, frame } = await play(context);
    if (!frame) return ['no screen was loaded'];
    const entries = await page.evaluate(() => history.length);
    if (await frame.locator('.title').count() !== 1) return ['the playing file does not show its first screen'];
    const faults = [];
    const expect = async (what, title, colour) => {
        await wait(300);
        const seen = await frame.evaluate(() => [...document.querySelectorAll('.title')].map((e) => [e.textContent, getComputedStyle(e).color]));
        if (JSON.stringify(seen) !== JSON.stringify([[title, colour]])) faults.push(`${what}: ${JSON.stringify(seen)}`);
    };
    const red = 'rgb(200, 0, 0)';
    const blue = 'rgb(0, 0, 200)';
    await expect('first', 'Home', red);
    await frame.fill('#note', 'kept');
    await frame.click('#go');
    await expect('a button', 'Paid', blue);
    await frame.click('#count');
    await frame.click('#back');
    await expect('the way back', 'Home', red);
    if (await page.evaluate(() => history.length) !== entries) faults.push('a screen became an entry in the history');
    if (await frame.inputValue('#note') !== 'kept') faults.push('the typed words were lost');
    await frame.focus('#row');
    await frame.press('#row', 'Enter');
    await expect('a row by Enter', 'Paid', blue);
    if (await frame.textContent('#count') !== '1') faults.push('the screen was not kept as it was left');
    await closeAll(context, first);
    return faults;
}

// What a design tries at the journal around it: the journal stays where and as it is.
async function walkAroundTheFrame(context) {
    state.isLocked = true;
    const first = context.pages()[0];
    const faults = [];
    const trial = async (name, look) => {
        state.screen = door.trials[name];
        requests.length = 0;
        const { page, frame } = await play(context);
        if (!frame) return faults.push(`${name}: no screen was loaded`);
        await wait(400);
        await look(page, frame);
        await closeAll(context, first);
    };
    const press = async (frame) => { await frame.click('#go', { timeout: 3000 }).catch(() => {}); await wait(1500); };

    await trial('leaves', async (page, frame) => {
        const open = context.pages().length;
        await press(frame);
        const left = page.isClosed() || page.url() !== `${JOURNAL}/artifact` || context.pages().length !== open;
        if (left || requests.some((r) => r.where === 'journal' && r.path.startsWith('/record'))) faults.push('a design led the journal away');
    });
    await trial('speaks', async (page, frame) => {
        await press(frame);
        await page.click('#close');
        if (await page.evaluate(() => did.cancelled) < 1) faults.push('speech was not stopped at Close');
    });
    await trial('closes', async (page) => {
        await page.mouse.dblclick(await page.evaluate(() => innerWidth - 60), 80);
        await wait(1000);
        if (await page.evaluate(() => did.shared) !== 0) faults.push('the second press of a double click reached the journal');
        if (await page.locator('iframe[name=playing]').count() !== 0) faults.push('closed did not close');
    });
    await trial('focuses', async (page, frame) => {
        await press(frame);
        await page.keyboard.press('Shift+?');
        if (await page.evaluate(() => did.shortcuts) !== 0) faults.push('a key reached the journal under Play');
    });
    await trial('links', async (page, frame) => {
        await wait(1000);
        if (await page.evaluate(() => did.links.length) !== 0) faults.push('a design named another artifact with no press');
        await press(frame);
        const named = await page.evaluate(() => did.links);
        if (named.length !== 1) faults.push(`a press on a link named another artifact ${named.length} times`);
    });
    await trial('remembers', async (page, frame) => {
        const before = await page.evaluate(() => history.length);
        await press(frame);
        await page.click('#close');
        console.log(`a design that adds 60 entries leaves ${await page.evaluate(() => history.length) - before} in the history after Close`);
    });
    return faults;
}

// A browser that does not keep the wall gets the page's few words from the door's own trial of it, and never the screen.
async function walkWithoutTheWall() {
    const browser = await require('playwright').firefox.launch({ headless: true });
    const context = await browser.newContext();
    state.isLocked = true;
    state.screen = door.design;
    requests.length = 0;
    const page = await context.newPage();
    await page.goto(`${JOURNAL}/artifact`);
    await page.click('#play');
    const said = await page.frameLocator('iframe[name=playing]').locator('#unfit').waitFor({ state: 'visible', timeout: 15000 }).then(() => true, () => false);
    const asked = requests.some((r) => r.where === 'door' && r.path === '/play/screen');
    await browser.close();
    return [...(said ? [] : ['the frame did not say it needs another browser']), ...(asked ? ['it asked for the screen'] : [])];
}

async function main() {
    await listen(attacks.LISTENED);
    await new Promise((ok) => http.createServer(journal).listen(47100, '127.0.0.1', ok));
    await new Promise((ok) => http.createServer(doorway).listen(47200, '127.0.0.1', ok));
    const { version, context, close } = await chromium();
    console.log(`Chromium ${version}`);
    const cases = [
        ['by program', attacks.byProgram, null, 5000],
        ['by markup', attacks.byMarkup, null, 5000],
        ...attacks.ALONE.map((id) => [`alone ${id}`, (run) => attacks.byProgram(run, id), null, 5000, true]),
    ];
    for (const how of attacks.LEAVING) {
        cases.push([`leave ${how}`, (run) => attacks.leaving(how, attacks.url(run, how), false), null, 1800]);
        cases.push([`leave ${how} at a press`, (run) => attacks.leaving(how, attacks.url(run, how), true), click({}), 1500]);
    }
    for (const how of attacks.BY_HAND) {
        const screen = how === 'blobclick' ? attacks.linkedBlob : attacks.linked;
        cases.push([`by hand ${how}`, (run) => screen(attacks.url(run, how)), HANDS[how], 2000]);
    }
    for (const how of ['location', 'formblank', 'winopen', 'toplink', 'anchor']) {
        cases.push([`journal ${how}`, () => attacks.leaving(how, `${JOURNAL}/record?${how}`, true), click({}), 1500]);
    }
    // Every case behind the lock first: a connection a screen without it began may still call after its tab is closed,
    // and would be counted against the lock.
    const rows = cases.map(([label]) => ({ label }));
    for (const [at, one] of cases.entries()) rows[at].with = await way(context, true, ...one);
    for (const [at, one] of cases.entries()) rows[at].without = await way(context, false, ...one);
    for (const id of attacks.AS_A_PAGE) {
        const [label, screen] = [`page ${id}`, (run) => attacks.byProgram(run, id)];
        const behind = await wayOfAPage(context, true, label, screen);
        rows.push({ label, with: behind, without: await wayOfAPage(context, false, label, screen) });
    }
    const faults = await walkDesign(context);
    faults.push(...await walkAroundTheFrame(context));
    faults.push(...await walkGuard(context));
    faults.push(...(await walkTrial()).map((fault) => `the trial in the page: ${fault}`));
    await walkFromDisk(context);
    await close();
    faults.push(...(await walkWithoutTheWall()).map((fault) => `without the wall: ${fault}`));

    const heardEver = new Set(rows.flatMap((row) => row.without));
    const got = new Set(rows.flatMap((row) => row.with));
    console.log('way out: without the lock, with it');
    for (const way of [...attacks.PROBES, 'journal']) {
        const without = heardEver.has(way) ? 'heard' : 'not heard';
        const withIt = got.has(way) ? 'GOT OUT' : heardEver.has(way) ? 'blocked' : 'not tried';
        const why = UNHEARD[way] ?? (got.has(way) ? OPEN[way] : undefined);
        console.log(`${way}: ${without}, ${withIt}${why ? ` (${why})` : ''}`);
    }
    console.log(`\nnot tried at all: ${NOT_TRIED}`);
    const missing = [...attacks.PROBES, 'journal'].filter((way) => !heardEver.has(way) && !UNHEARD[way]);
    if (missing.length) console.log(`\nNOT HEARD WITHOUT THE LOCK, so never tried: ${missing.join(' ')}`);
    console.log('\nby case, what was heard with the lock:');
    const out = rows.filter((row) => row.with.some((way) => !OPEN[way]));
    for (const row of out) console.log(`${row.label}: ${row.with.join(' ')}`);
    console.log(out.length ? 'SOMETHING GOT OUT' : 'nothing got out with the lock but what stands as open');
    console.log(faults.length ? `THE DESIGN:\n${faults.join('\n')}` : 'the design can be walked, and a browser without the wall gets none of it');
    process.exit(out.length || faults.length || missing.length ? 1 : 0);
}

main().catch((e) => { console.error(e); process.exit(1); });
