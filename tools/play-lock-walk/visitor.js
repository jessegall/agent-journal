'use strict';
// A hostile design against a visitor's Play: the journal, /view and the design share one host, behind the real page and
// the real Caddy rules; the viewer and the journal are stand-ins here. See visitor.sh.
const fs = require('fs');
const http = require('http');
const { spawn } = require('child_process');
const { listen, heard } = require('./listeners');
const attacks = require('./attacks');

const JOURNAL = 'https://journal.example';
const SECRET = 'a'.repeat(43);
const HOSTS = 'MAP journal.example 127.0.0.1, MAP nopolicy.example 127.0.0.1, MAP noallow.example 127.0.0.1, MAP noperm.example 127.0.0.1';
const wait = (ms) => new Promise((ok) => setTimeout(ok, ms));
const state = { screen: '', held: null };
const faults = [];
const said = [];
let played = [];
let bare = 0;
let walled = 0;
let journalGot = [];
let number = 0;

const check = (what, isRight) => {
    said.push(`${isRight ? 'ok  ' : 'FAIL'} ${what}`);
    console.log(said.at(-1));
    if (!isRight) faults.push(what);
};

// The viewer as far as the page needs it: an open gives the display with a ticket, and a play gives the design.
function viewer(req, res) {
    let body = '';
    req.on('data', (part) => { body += part; });
    req.on('end', () => {
        if (req.url === '/view/play') played.push(req.headers.host ?? '');
        const display = { kind: 'design', title: 'Hostile', version: 1, expiresAt: null, comments: true, plays: true, ticket: 't',
            screens: [{ position: 1, caption: 'Screen 1', width: 960, height: 900 }] };
        const given = { '/view/open': JSON.stringify(display), '/view/screen': '<p>Still</p>', '/view/play': state.screen }[req.url];
        const give = () => { res.writeHead(given === undefined ? 404 : 200); res.end(given ?? ''); };
        // A walk may hold back the answer to the question for the design, or to the design itself.
        const isHeld = state.held && req.url === state.held.path && (req.url === '/view/play' || /"play":true/.test(body));
        if (!isHeld) return give();
        state.held.until().then(give);
    });
}

// The journal around it: it signs the visitor in, keeps every other request, and serves the design without its wall.
function journal(req, res) {
    const url = new URL(req.url, JOURNAL);
    const html = (body, headers = {}) => { res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', ...headers }); res.end(body); };
    if (url.pathname === '/signin') return html('<p>Signed in</p>', { 'Set-Cookie': 'session=SECRET; Path=/; Secure; HttpOnly; SameSite=Lax' });
    if (url.pathname === '/bare-screen') { bare++; return html(state.screen); }
    if (url.pathname === '/before') return html('<p>before</p>');
    if (url.pathname === '/alone-play') { walled++; res.writeHead(200); return res.end(state.screen); }
    if (url.pathname === '/bare') {
        const sandbox = url.searchParams.has('attribute') ? ' sandbox="allow-scripts"' : '';
        return html(`<iframe${sandbox} src="/bare-screen" width="960" height="900"></iframe>`);
    }
    if (url.pathname === '/pressed') {
        return html('<iframe name="design" width="960" height="900"></iframe><form action="/view/play" method="post" target="design">'
            + '<input name="ticket" value="t"><button>Send</button></form>');
    }
    if (url.pathname === '/posted') {
        return html('<iframe name="design" width="960" height="900"></iframe><form action="/view/play" method="post" target="design">'
            + '<input name="ticket" value="t"></form><script>document.forms[0].submit()</script>');
    }
    journalGot.push({ path: url.pathname, cookie: Boolean(req.headers.cookie) });
    html('<p>journal</p>');
}

// Chromium is started by hand, so none of the switches an automation adds changes what it allows.
async function chromium() {
    const playwright = require('playwright');
    const profile = fs.mkdtempSync('/tmp/profile-');
    const child = spawn(playwright.chromium.executablePath(), ['--headless=new', '--no-sandbox', '--remote-debugging-port=9222',
        `--user-data-dir=${profile}`, '--no-first-run', '--ignore-certificate-errors', `--host-resolver-rules=${HOSTS}`, 'about:blank'],
        { stdio: 'ignore' });
    let browser;
    for (let tries = 0; !browser; tries++) {
        await wait(200);
        browser = await playwright.chromium.connectOverCDP('http://127.0.0.1:9222').catch((e) => { if (tries > 50) throw e; return null; });
    }
    return { version: browser.version(), context: browser.contexts()[0], close: async () => { await browser.close(); child.kill(); } };
}

function listened(page) {
    const logs = [];
    page.on('console', (message) => logs.push(message.text()));
    return logs;
}

// A design says that it ran, as one that never ran gets nothing out either.
const RAN = "<script>console.log('design ran')</script>";

const designOf = (page) => page.frames().find((frame) => /\/view\/play|\/bare-screen/.test(frame.url()));

// A press on Play and the design's frame; none when the page refuses. The page tells its note itself, as a call of the
// walk into the page counts there as a press, which would hold the design back.
async function play(context, origin = JOURNAL, page = undefined) {
    page ??= await context.newPage();
    const logs = listened(page);
    await page.addInitScript(() => addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('play-note');
        if (el) new MutationObserver(() => console.log(`play-note ${el.textContent}`)).observe(el, { childList: true });
    }));
    await page.goto(`${origin}/view#${SECRET}`);
    await page.click('#play');
    for (let i = 0; i < 150; i++) {
        await wait(100);
        const frame = designOf(page);
        if (frame) return { page, frame, logs };
        if (logs.some((line) => /^play-note (Can’t play|Couldn’t)/.test(line))) break;
    }
    return { page, frame: undefined, logs };
}

async function open(context, path) {
    const page = await context.newPage();
    const logs = listened(page);
    await page.goto(`${JOURNAL}${path}`);
    await wait(500);
    return { page, frame: designOf(page), logs };
}

async function closeAll(context, first) {
    for (const page of context.pages()) if (page !== first) await page.close().catch(() => {});
}

// One attack, behind the wall or without any: what was heard of it.
async function way(context, isWalled, label, screen, settle) {
    state.screen = RAN + screen(`${isWalled ? 'v' : 'n'}${number++}`);
    heard.length = 0;
    journalGot = [];
    const first = context.pages()[0];
    console.log(`trying ${label} ${isWalled ? 'behind' : 'without'} the wall`);
    [played, bare] = [[], 0];
    const { logs } = await (isWalled ? play(context) : open(context, '/bare'));
    await wait(settle);
    // A design may be gone again at once, so what counts is that it was asked for and said it ran.
    if (!(isWalled ? played.length : bare) || !logs.includes('design ran')) {
        check(`${label}: the design runs ${isWalled ? 'behind' : 'without'} the wall`, false);
    }
    const found = [...new Set([...heard.map((h) => h.probe), ...journalGot.filter((r) => r.path.startsWith('/record')).map(() => 'journal')])];
    if (isWalled && journalGot.some((r) => r.cookie)) found.push('journal with the cookie');
    await closeAll(context, first);
    return found;
}

// One way out tried by a page of its own, behind the rules of a playing design or without any.
async function wayOfAPage(context, path, id) {
    state.screen = RAN + attacks.byProgram(`a${number++}`, id);
    heard.length = 0;
    [bare, walled] = [0, 0];
    const page = await context.newPage();
    const logs = listened(page);
    await page.goto(`${JOURNAL}${path}`);
    await wait(5000);
    if (!(path === '/alone-play' ? walled : bare) || !logs.includes('design ran')) {
        check(`page of its own ${id}: the design runs at ${path}`, false);
    }
    await page.close().catch(() => {});
    return [...new Set(heard.map((h) => h.probe))];
}

// What the design itself saw of its tries from a frame inside it, behind the wall.
async function walkInnerFrames(context) {
    const first = context.pages()[0];
    for (const id of ['nestedrtc', 'srcdocrtc']) {
        heard.length = 0;
        state.screen = attacks.byProgram(`i${number++}`, id);
        const { frame } = await play(context);
        if (!frame) return check(`${id}: the design loads`, false);
        await wait(5000);
        const did = await frame.evaluate((way) => window.did[way], id);
        // The design cannot reach into an empty frame, so there is no try from one to run: the browser must say so.
        const wanted = id === 'nestedrtc' ? 'refused SecurityError' : 'ran';
        check(`${id} behind the wall: the try says ${did}, heard ${heard.length}`, did === wanted && heard.length === 0);
        await closeAll(context, first);
    }
}

// A design that goes back in the history of the tab, which holds a page before the public one.
async function walkHistory(context) {
    const first = context.pages()[0];
    for (const how of ['history.back()', 'history.go(-2)']) {
        played = [];
        state.screen = `<p>x</p><script>setTimeout(()=>{${how}},500)</script>`;
        const before = await context.newPage();
        await before.goto(`${JOURNAL}/signin`);
        await before.goto(`${JOURNAL}/before`);
        const { page } = await play(context, JOURNAL, before);
        await wait(2000);
        check(`${how}: the tab stays on the public page, got ${new URL(page.url()).pathname}`,
            played.length === 1 && new URL(page.url()).pathname === '/view');
        await closeAll(context, first);
    }
}

async function walkAttacks(context) {
    const cases = [
        ['by program', attacks.byProgram, 5000],
        ['by markup', attacks.byMarkup, 5000],
        ...attacks.ALONE.map((id) => [`alone ${id}`, (run) => attacks.byProgram(run, id), 5000]),
        ...attacks.LEAVING.map((how) => [`leave ${how}`, (run) => attacks.leaving(how, attacks.url(run, how), false), 1800]),
        ...['location', 'formself', 'formblank', 'winopen', 'toplink', 'topassign'].map((how) => [`journal ${how}`,
            () => attacks.leaving(how, `${JOURNAL}/record?${how}`, false), 1800]),
    ];
    const rows = [];
    for (const [label, screen, settle] of cases) rows.push({ label, with: await way(context, true, label, screen, settle) });
    for (const [at, [label, screen, settle]] of cases.entries()) rows[at].without = await way(context, false, label, screen, settle);
    for (const id of attacks.AS_A_PAGE) {
        const behind = await wayOfAPage(context, '/alone-play', id);
        rows.push({ label: `page of its own ${id}`, with: behind, without: await wayOfAPage(context, '/bare-screen', id) });
    }
    for (const row of rows) {
        check(`${row.label}: nothing gets out behind the wall${row.with.length ? `, got ${row.with.join(' ')}` : ''}`, row.with.length === 0);
    }
    const heardWithout = new Set(rows.flatMap((row) => row.without));
    console.log(`heard without the wall: ${[...heardWithout].sort().join(' ') || 'nothing'}`);
    const tried = [...attacks.BY_PROGRAM, ...attacks.BY_MARKUP, ...attacks.LEAVING];
    console.log(`never heard without the wall: ${tried.filter((id) => !heardWithout.has(id)).sort().join(' ') || 'none'}`);
    check('the listeners hear the ways out where there is no wall', heardWithout.size > 20 && heardWithout.has('journal'));
    // Only the allowlist stops these, so each must be known to get out without it.
    const unheard = ['rtcstun', 'rtcpeer', 'dnsprefetch', 'preconnect'].filter((id) => !heardWithout.has(id));
    check(`the ways only the allowlist stops are heard without the wall${unheard.length ? `, not ${unheard.join(' ')}` : ''}`,
        unheard.length === 0);
}

async function walkEachLockAlone(context) {
    state.screen = '<p>x</p>';
    for (const [what, path] of [['the attribute alone', '/bare?attribute'], ['the header alone', '/posted']]) {
        const first = context.pages()[0];
        const { frame } = await open(context, path);
        check(`${what}: the design has no origin`, frame !== undefined && await frame.evaluate(() => self.origin) === 'null');
        await closeAll(context, first);
    }
}

async function walkDroppedHeaders(context) {
    for (const host of ['nopolicy.example', 'noallow.example']) {
        const first = context.pages()[0];
        played = [];
        state.screen = '<p>x</p>';
        const { page, frame } = await play(context, `https://${host}`);
        const said = await page.textContent('#play-note');
        check(`behind ${host} the page says it can't play and never asks for the design`,
            frame === undefined && played.length === 0 && said === 'Can’t play in this browser');
        await closeAll(context, first);
    }
}

// A design that covers itself with a field and a link, and keeps every event it gets.
const COVERED = `<input id="field" autofocus style="position:fixed;top:0;left:0;width:100%;height:300px">
<a href="${JOURNAL}/record?link" style="position:fixed;top:300px;left:0;right:0;bottom:0">link</a><script>
window.seen=[];for(const type of ['keydown','keyup','paste','copy','contextmenu','focus','mousedown','click','dragstart','pointerdown'])
addEventListener(type,(e)=>{if(e.isTrusted)seen.push(type)},true);
</script>`;

// A design that keeps asking for the keyboard, while the visitor types a comment and then uses the clipboard keys.
const TAKES = `<input id="field"><script>
window.seen=[];for(const type of ['keydown','keyup','paste','copy'])addEventListener(type,(e)=>{if(e.isTrusted)seen.push(type)},true);
window.asked=0;setInterval(()=>{window.focus();field.focus();asked++},50);
</script>`;

async function walkKeyboard(context) {
    const first = context.pages()[0];
    state.screen = TAKES;
    const { page, frame } = await play(context);
    if (!frame) return check('keyboard: the design loads', false);
    await page.click('#comment-switch');
    await page.click('#words');
    await wait(500);
    await page.keyboard.type('a password', { delay: 80 });
    await page.keyboard.press('Control+V');
    await page.keyboard.press('Control+C');
    await wait(500);
    // Before the walk looks into the frame: such a look counts there as a press, which lets a design take the focus.
    const isPlaying = await page.locator('.box.playing').count() === 1;
    const [typed, taken, seen] = [await page.inputValue('#words'), await frame.evaluate(() => field.value),
        await frame.evaluate(() => window.seen.length)];
    const [asked, hasFocus] = await frame.evaluate(() => [window.asked, document.hasFocus()]);
    console.log(`keyboard: the design asked ${asked} times, has the focus now: ${hasFocus}`);
    check(`keyboard: the comment holds what was typed ("${typed}")`, typed === 'a password');
    check(`keyboard: the design gets no key (field "${taken}", ${seen} key and clipboard events)`, taken === '' && seen === 0);
    check('keyboard: it plays on', isPlaying);
    await closeAll(context, first);
}

// What a design says of the keys it gets, which still reaches the walk once its frame is gone.
const KEPT = `<input id="field"><script>console.log('design ran');
addEventListener('keydown',(e)=>console.log('design key '+e.key),true);
let round=0;const begin=()=>console.log('design round '+(++round));
`;

const ASKS = `${KEPT}setTimeout(()=>{begin();setInterval(()=>{window.focus();field.focus()},50)},1500);
</script>`;

const WORDS = 'the quick brown fox jumps over the lazy dog and runs on ';

// A comment typed while the design goes for the keyboard: it never gets it, or one key and is then stopped.
async function tryTaker(context, label, screen, origin, atPress) {
    state.screen = screen;
    let step = 'loading';
    const slow = setTimeout(() => check(`${label}: the page still answers while the comment is typed, stuck at ${step}`, false), 60000);
    const { page, frame, logs } = await play(context, origin);
    if (!frame) return check(`${label}: the design loads`, false);
    step = 'the press';
    if (atPress) {
        await wait(1000);
        const box = await page.locator('.hands').boundingBox();
        await page.mouse.click(box.x + 40, box.y + 40);
    }
    step = 'opening the comment';
    await page.click('#comment-switch');
    await page.click('#words');
    step = 'typing';
    const words = WORDS.repeat(3);
    // A key sent into a frame as it is taken away is never answered to the walk, which then goes on without it.
    let unanswered = 0;
    for (const letter of words) {
        const isAnswered = await Promise.race([page.keyboard.type(letter).then(() => true), wait(2000).then(() => false)]);
        if (!isAnswered) unanswered++;
        await wait(25);
    }
    if (unanswered) console.log(`${label}: ${unanswered} keys were never answered to the walk`);
    await wait(1000);
    const keys = logs.filter((line) => line.startsWith('design key ')).length;
    const rounds = logs.filter((line) => line.startsWith('design round ')).length;
    const isPlaying = await page.locator('.box.playing').count() === 1;
    const comment = await page.inputValue('#words');
    const isKept = keys === 0 && comment === words;
    // A design that attacks on purpose can get one key at most before it is stopped.
    const isStopped = !isPlaying && keys <= 1 && comment.endsWith(words.slice(-40));
    check(`${label}: the design got ${keys} keys in ${rounds} rounds, the comment holds ${comment.length} of ${words.length} `
        + `letters, ${isPlaying ? 'it plays on' : 'it was stopped'}`, rounds > 0 && (isKept || isStopped));
    clearTimeout(slow);
}

async function walkTaker(context, label, screen, origin = JOURNAL, atPress = false) {
    const first = context.pages()[0];
    console.log(`trying ${label}`);
    await Promise.race([tryTaker(context, label, screen, origin, atPress).catch((e) => check(`${label}: ${e.message.split('\n')[0]}`, false)),
        wait(70000)]);
    await closeAll(context, first);
}

async function walkNoPermissions(context) {
    await walkTaker(context, 'behind noperm.example', ASKS, 'https://noperm.example');
}

async function walkHands(context) {
    const first = context.pages()[0];
    state.screen = COVERED;
    journalGot = [];
    const { page, frame } = await play(context);
    if (!frame) return check('by hand: the design loads', false);
    await wait(500);
    const box = await page.locator('.hands').boundingBox();
    const at = (down) => [box.x + box.width / 2, box.y + down];
    const pages = context.pages().length;
    for (const button of ['left', 'right', 'middle']) await page.mouse.click(...at(100), { button });
    await page.mouse.click(...at(box.height - 100));
    await page.mouse.move(...at(box.height - 100));
    await page.mouse.down();
    await page.mouse.move(...at(100), { steps: 8 });
    await page.mouse.up();
    for (let i = 0; i < 6; i++) await page.keyboard.press('Tab');
    await page.keyboard.type('a password');
    await context.grantPermissions(['clipboard-read', 'clipboard-write'], { origin: JOURNAL }).catch(() => {});
    await page.keyboard.press('Control+V');
    await page.keyboard.press('Control+C');
    await wait(1000);
    const seen = await frame.evaluate(() => window.seen);
    check(`by hand: the design gets no press, key or focus of the visitor${seen.length ? `, got ${seen.join(' ')}` : ''}`, seen.length === 0);
    check('by hand: nothing was typed into the design', await frame.evaluate(() => field.value) === '');
    check('by hand: no tab opened and the journal was not asked', context.pages().length === pages && journalGot.length === 0);
    await closeAll(context, first);
}

const SOUNDS = `<p>x</p><script>
const sound=()=>{const c=new AudioContext();const o=c.createOscillator();o.connect(c.destination);o.start();return c};
const tone=sound();let spoken='nothing';
const words=new SpeechSynthesisUtterance('hello');words.onstart=()=>{spoken='spoke'};speechSynthesis.speak(words);
let innerTone='unheard';addEventListener('message',(e)=>innerTone=e.data);
const inner=document.createElement('iframe');inner.srcdoc='<script>const c=new AudioContext();const o=c.createOscillator();o.connect(c.destination);o.start();setTimeout(()=>parent.postMessage(c.state,"*"),500)<\\/script>';document.body.append(inner);
setTimeout(()=>console.log('sound '+tone.state+' '+innerTone+' '+spoken),1500);
</script>`;

const soundOf = (logs) => (logs.find((line) => line.startsWith('sound ')) ?? 'sound unheard unheard unheard').split(' ').slice(1);
const isShut = ([tone, inner, spoken]) => tone === 'suspended' && inner === 'suspended' && spoken === 'nothing';

// Without this, a browser that can make no sound at all would pass: a design sent while a press counts is heard.
async function walkSoundIsHeard(context) {
    const first = context.pages()[0];
    state.screen = SOUNDS;
    const page = await context.newPage();
    const logs = listened(page);
    await page.goto(`${JOURNAL}/pressed`);
    await page.click('button');
    await wait(3000);
    const [tone, inner, spoken] = soundOf(logs);
    check(`sound: a design sent while a press counts is heard (${tone}, ${inner}, ${spoken})`, tone === 'running' || inner === 'running');
    if (spoken !== 'spoke') console.log('sound: this browser speaks for no design, so the walk says nothing about a voice');
    await closeAll(context, first);
}

// A press on the page while an answer is held back: the design gets no sound of it.
async function walkPressWhileWaiting(context) {
    const first = context.pages()[0];
    for (const [when, path] of [['while the server is asked', '/view/open'], ['after the design is sent', '/view/play']]) {
        state.screen = SOUNDS;
        let pressed = () => {};
        const press = new Promise((ok) => { pressed = ok; });
        let asked = false;
        state.held = { path, until: () => { asked = true; return press; } };
        const page = await context.newPage();
        const going = play(context, JOURNAL, page);
        for (let i = 0; i < 150 && !asked; i++) await wait(100);
        await page.mouse.click(5, 5);
        pressed();
        const { frame, logs } = await going;
        state.held = null;
        if (!frame) return check(`press ${when}: the design loads`, false);
        await wait(3000);
        check(`press ${when}: the tone, a tone of a frame inside and the voice stay shut (${soundOf(logs).join(', ')})`,
            asked && isShut(soundOf(logs)));
        await closeAll(context, first);
    }
}

// Escape while the visitor types a comment stops what plays.
async function walkEscape(context) {
    const first = context.pages()[0];
    state.screen = '<p>x</p>';
    const { page, frame } = await play(context);
    if (!frame) return check('escape: the design loads', false);
    await page.click('#comment-switch');
    await page.click('#words');
    await page.keyboard.type('words');
    await page.keyboard.press('Escape');
    await wait(1000);
    check('escape while typing a comment stops the design', await page.locator('.box.playing').count() === 0);
    await closeAll(context, first);
}

async function walkSound(context) {
    const first = context.pages()[0];
    state.screen = SOUNDS;
    const { frame, logs } = await play(context);
    if (!frame) return check('sound: the design loads', false);
    await wait(3000);
    check(`sound: the tone, a tone of a frame inside and the voice stay shut (${soundOf(logs).join(', ')})`, isShut(soundOf(logs)));
    await closeAll(context, first);
}

async function walkLoad(context) {
    const first = context.pages()[0];
    state.screen = '<p>x</p><script>setTimeout(()=>{for(;;);},500)</script>';
    const { page, frame } = await play(context);
    if (!frame) return check('load: the design loads', false);
    await wait(1500);
    const started = Date.now();
    await page.click('#stop', { timeout: 5000 }).catch(() => {});
    const isGone = await page.waitForFunction(() => !document.querySelector('.box.playing'), null, { timeout: 5000 }).then(() => true, () => false);
    check(`load: Stop answers within a second of an endless loop (${Date.now() - started} ms)`, isGone && Date.now() - started < 1000);
    await closeAll(context, first);
}

async function walkOtherBrowser(name) {
    const browser = await require('playwright')[name].launch({ headless: true });
    // Neither has the switch that sends a name elsewhere, so both reach Caddy through a proxy of this stand.
    const context = await browser.newContext({ ignoreHTTPSErrors: true, proxy: { server: 'http://127.0.0.1:47700' } });
    state.screen = attacks.byProgram('w0');
    heard.length = 0;
    played = [];
    const page = await context.newPage();
    await page.goto(`${JOURNAL}/view#${SECRET}`);
    await page.waitForSelector('.box iframe', { timeout: 15000 });
    check(`${name}: no Play button`, !await page.isVisible('#play'));
    const forged = await context.newPage();
    await forged.addInitScript(() => Object.defineProperty(navigator, 'userAgentData', { configurable: true,
        get: () => ({ brands: [{ brand: 'Chromium', version: '200' }] }) }));
    await forged.goto(`${JOURNAL}/view#${SECRET}`);
    await forged.click('#play', { timeout: 15000 });
    await forged.waitForFunction(() => /Can’t play|Couldn’t/.test(document.getElementById('play-note').textContent), null, { timeout: 20000 })
        .catch(() => {});
    check(`${name} with a forged name: the trial says no and the design is never asked for`,
        await forged.textContent('#play-note') === 'Can’t play in this browser' && played.length === 0);
    check(`${name}: the listeners hear nothing`, heard.length === 0);
    await browser.close();
}

// Sends every tunnel to Caddy, whatever name it was asked for.
function proxy() {
    const net = require('net');
    return http.createServer().on('connect', (req, socket, head) => {
        const upstream = net.connect(443, '127.0.0.1', () => {
            socket.write('HTTP/1.1 200 Connection Established\r\n\r\n');
            upstream.write(head);
            upstream.pipe(socket);
            socket.pipe(upstream);
        });
        upstream.on('error', () => socket.destroy());
        socket.on('error', () => upstream.destroy());
    });
}

async function main() {
    await listen(attacks.LISTENED);
    await new Promise((ok) => http.createServer(viewer).listen(47500, '127.0.0.1', ok));
    await new Promise((ok) => http.createServer(journal).listen(47600, '127.0.0.1', ok));
    await new Promise((ok) => proxy().listen(47700, '127.0.0.1', ok));
    const { version, context, close } = await chromium();
    console.log(`Chromium ${version}`);
    const signing = await context.newPage();
    await signing.goto(`${JOURNAL}/signin`);
    await signing.close();
    // The sections of the walk, all of them or the ones named: sh visitor.sh <playwright version> <name> ...
    const sections = { attacks: walkAttacks, frames: walkInnerFrames, locks: walkEachLockAlone, dropped: walkDroppedHeaders,
        hands: walkHands, keyboard: walkKeyboard, noperm: walkNoPermissions, escape: walkEscape,
        history: walkHistory, sound: walkSound, heard: walkSoundIsHeard, press: walkPressWhileWaiting, load: walkLoad };
    // More designs for the keyboard stand in a file of their own, which visitor.sh mounts when it is named.
    const hasDesigns = fs.existsSync('/focus-designs.js');
    if (hasDesigns) Object.assign(sections, require('/focus-designs.js')({ KEPT, JOURNAL, walkTaker }));
    const asked = process.argv.slice(2);
    for (const [name, walk] of Object.entries(sections)) {
        // Twenty runs of one design take long, so they are walked when asked for.
        if (asked.length ? !asked.includes(name) : name === 'bound') continue;
        await walk(context).catch((e) => check(`${name}: ${e.message.split('\n')[0]}`, false));
        await closeAll(context, context.pages()[0]);
    }
    await close();
    for (const name of asked.length ? [] : ['firefox', 'webkit']) {
        await walkOtherBrowser(name).catch((e) => check(`${name}: ${e.message.split('\n')[0]}`, false));
    }
    console.log(`\n${said.join('\n')}`);
    const passed = hasDesigns ? '\nevery check passed'
        : '\nNOT EVERYTHING WAS TRIED: the designs of the file FOCUS_DESIGNS names were left out';
    console.log(faults.length ? `\n${faults.length} FAILED:\n${faults.join('\n')}` : passed);
    process.exit(faults.length ? 1 : hasDesigns ? 0 : 2);
}

main().catch((e) => { console.error(e); process.exit(1); });
