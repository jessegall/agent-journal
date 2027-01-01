'use strict';
// The ten trials of Play against a real journal behind its own web server, in a headless Chromium: each prints yes or
// no with what was seen, and keeps a picture. node trials.cjs <file with the ids of the designs> <folder for pictures>
const fs = require('fs');
const { chromium, wait, pressTwice } = require('../../tools/play-lock-walk/chromium.cjs');

const JOURNAL = 'http://localhost:54700';
const DOOR = 'http://127.0.0.1:54710';
const [idsFile, pictures] = process.argv.slice(2);
const ids = JSON.parse(fs.readFileSync(idsFile, 'utf8'));

// Every ticket a page sent the door, by the address it went to.
const sent = {};
let failed = false;
let context;

function report(number, isRight, what, saw) {
    console.log(`${isRight ? 'yes' : 'no '} ${number}. ${what}\n       saw: ${saw}`);
    if (!isRight) failed = true;
}

// The most entries Chromium keeps in the history of one tab.
const KEPT_ENTRIES = 50;

const artifact = (name) => `${JOURNAL}/artifacts/${ids[name]}`;
const covers = (page) => page.locator('[data-play-screen]').count();
const dialogs = (page) => page.locator('[role=dialog]:visible, dialog[open]').count();
const shot = (page, number) => page.screenshot({ path: `${pictures}/trial-${number}.png` }).catch(() => {});

async function signIn() {
    const page = await context.newPage();
    await page.goto(`${JOURNAL}/login`);
    await page.locator('input[autocomplete=username]').fill('trial@example.com');
    await page.locator('input[autocomplete=current-password]').fill('trial-of-play-password');
    await page.locator('input[autocomplete=current-password]').press('Enter');
    await page.waitForURL((url) => !url.pathname.startsWith('/login'), { timeout: 30000 });
    await page.close();
}

// The page of the design, reached from the list.
async function opened(name, fromTheList = false) {
    const page = await context.newPage();
    page.on('request', (request) => {
        const ticket = request.method() === 'POST' && request.url().startsWith(DOOR)
            ? new URLSearchParams(request.postData() ?? '').get('ticket') : null;
        if (ticket) sent[new URL(request.url()).pathname] = ticket;
    });
    await page.goto(`${JOURNAL}/artifacts`);
    if (fromTheList) {
        // Led on by the list itself, as a link does it, so the list stays an entry that Back can end on.
        page.list = page.url();
        await page.evaluate((to) => { location.assign(to); }, artifact(name));
        await page.waitForURL(artifact(name));
    } else {
        await page.goto(artifact(name));
    }
    await page.locator('[data-play]').waitFor({ timeout: 30000 });
    return page;
}

const screenOf = (page) => page.frames().find((frame) => frame.url() === `${DOOR}/play/screen`);

async function play(page) {
    await page.locator('[data-play]').click();
    const warning = page.locator('[data-play-start]');
    const asked = await warning.waitFor({ timeout: 3000 }).then(() => true, () => false);
    if (asked) await warning.click();
    for (let i = 0; i < 150; i++) {
        const frame = screenOf(page);
        if (frame && await frame.locator('h1').count().catch(() => 0)) return frame;
        await wait(100);
    }
    await shot(page, 'no-screen');
    throw new Error('no screen was loaded after a press on Play');
}

const trials = {
    async 1() {
        const page = await opened('opens');
        const frame = await play(page);
        const origin = await frame.evaluate(() => self.origin);
        const door = page.frames().find((one) => one.url() === `${DOOR}/play`);
        const line = door ? await door.locator('header span').textContent() : '';
        await shot(page, 1);
        report(1, Boolean(door) && line !== '' && origin === 'null', 'the door\'s page shows, and the screen has no origin',
            `the door's line "${line}", the screen's origin "${origin}"`);
    },

    async 2() {
        const page = await opened('leaves');
        const frame = await play(page);
        const before = { url: page.url(), pages: context.pages().length, entries: await page.evaluate(() => history.length) };
        let led = 0;
        context.on('request', (request) => { if (request.url().includes('led=')) led++; });
        await frame.locator('#go').click();
        await wait(3000);
        await shot(page, 2);
        const after = { url: page.isClosed() ? 'closed' : page.url(), pages: context.pages().length };
        const isStill = after.url === before.url && after.pages === before.pages && led === 0;
        report(2, isStill, 'a design leads the journal nowhere',
            `the journal at ${after.url}, ${after.pages - before.pages} new tabs, ${led} requests it asked for`);
    },

    async 3() {
        const page = await opened('speaks');
        await page.evaluate(() => {
            window.cancelled = 0;
            const cancel = speechSynthesis.cancel.bind(speechSynthesis);
            speechSynthesis.cancel = () => { window.cancelled++; cancel(); };
        });
        const frame = await play(page);
        await frame.locator('#go').click();
        await wait(1000);
        const voices = await frame.evaluate(() => Number(document.body.dataset.said ?? 0));
        const spoke = await frame.evaluate(() => speechSynthesis.speaking);
        await page.locator('[data-play-close]').click();
        await wait(1000);
        const cancelled = await page.evaluate(() => window.cancelled);
        const isGone = await covers(page) === 0;
        if (voices === 0 && cancelled > 0 && isGone) {
            await shot(page, 3);
            console.log(`--  3. speech stops at Close: not heard, as this browser has no voice\n       saw: cancel called ${cancelled} `
                + 'times at Close, the frame gone');
            return;
        }
        // The browser speaks one text at a time: a short one only starts once the long one has stopped.
        const isFree = await page.evaluate(() => new Promise((ok) => {
            const short = new SpeechSynthesisUtterance('two');
            short.onstart = short.onend = () => ok(true);
            setTimeout(() => ok(false), 5000);
            speechSynthesis.speak(short);
        }));
        await shot(page, 3);
        report(3, isGone && spoke && isFree, 'speech stops at Close',
            `${voices} voices, ${spoke ? 'the design spoke' : 'the design could not be heard to speak'}, cancel called `
            + `${cancelled} times, ${isFree ? 'the next text started' : 'the next text did not start'}`);
    },

    async 4() {
        const page = await opened('closes');
        const share = await page.locator('[data-artifact-share]').boundingBox();
        const frame = await play(page);
        // The door's own line stands at the top, over Share: the press goes as near Share as the design reaches.
        const screen = await (await frame.frameElement()).boundingBox();
        const x = share.x + share.width / 2;
        const y = Math.max(share.y + share.height / 2, screen.y + 10);
        // Every press that reaches the journal under Play, wherever it lands.
        await page.evaluate(() => {
            window.presses = 0;
            document.getElementById('app').addEventListener('pointerdown', () => { window.presses++; }, true);
        });
        await pressTwice(page, x, y);
        await wait(1500);
        await shot(page, 4);
        const under = await page.evaluate(() => window.presses);
        const open = await dialogs(page);
        const isClosed = await covers(page) === 0;
        // Without Play the same press does reach the journal, or the count above says nothing.
        await page.mouse.click(x, y).catch(() => {});
        await wait(500);
        const control = await page.evaluate(() => window.presses);
        report(4, isClosed && under === 0 && control > 0 && open === 0,
            'a double click near Share reaches nothing under Play',
            `Play ${isClosed ? 'closed' : 'still open'}, ${under} presses reached the journal and ${control} once Play was gone, `
            + `${open} dialogs open, pressed at ${Math.round(x)},${Math.round(y)} with the design from ${Math.round(screen.y)} down`);
    },

    async 5() {
        const page = await opened('focuses');
        await page.keyboard.press('Shift+?');
        await wait(800);
        const control = await dialogs(page);
        await page.keyboard.press('Escape');
        await wait(800);
        const frame = await play(page);
        await frame.locator('#go').click();
        await wait(4000);
        await page.keyboard.press('Shift+?');
        await wait(800);
        await shot(page, 5);
        const under = await dialogs(page);
        report(5, control > 0 && under === 0, 'no help opens under Play after the design takes the journal\'s keyboard',
            `without Play ? opened ${control} dialogs, under Play ${under}`);
    },

    async 6() {
        const page = await opened('remembers', true);
        const { list } = page;
        const url = page.url();
        const before = await page.evaluate(() => history.length);
        const frame = await play(page);
        await frame.locator('#go').click();
        await wait(1500);
        await page.locator('[data-play-close]').click();
        await wait(1000);
        const stayed = page.url() === url;
        const added = await page.evaluate(() => history.length) - before;
        // One press of Back at a time: the next one only once the browser has moved. Our page is watched for adding
        // an entry of its own, which would take the reader back.
        const cdp = await context.newCDPSession(page);
        const entry = async () => (await cdp.send('Page.getNavigationHistory')).currentIndex;
        await page.evaluate(() => {
            window.pushed = 0;
            const push = history.pushState.bind(history);
            history.pushState = (...given) => { window.pushed++; push(...given); };
        });
        const from = await entry();
        const first = (await cdp.send('Page.getNavigationHistory')).entries.slice(0, 3)
            .map((one) => new URL(one.url).pathname).join(', ');
        let presses = 0;
        let pushed = 0;
        let stuck = 0;
        while (presses < 100 && stuck < 3 && page.url() === url) {
            const at = await entry();
            presses++;
            await page.evaluate(() => history.back()).catch(() => {});
            let moved = false;
            for (let i = 0; i < 20 && !moved; i++) {
                await wait(100);
                moved = page.url() !== url || await entry() !== at;
            }
            stuck = moved ? 0 : stuck + 1;
            if (page.url() === url) pushed = await page.evaluate(() => window.pushed).catch(() => pushed);
        }
        await shot(page, 6);
        // Chromium keeps 50 entries: a design that adds more pushes out the oldest, and then Back ends on this page.
        const isOut = page.url() === list || (from === KEPT_ENTRIES - 1 && await entry() === 0);
        if (page.url() === url) await page.locator(`a[href="${new URL(list).pathname}"], a[href="${list}"]`).first().click();
        await page.waitForURL(list, { timeout: 10_000 }).catch(() => {});
        const isLeft = page.url() === list;
        report(6, stayed && pushed === 0 && isOut && isLeft, 'Close leaves the page in place, and the reader gets out of it',
            `${stayed ? 'the page in place after Close' : 'another page after Close'}, ${added} entries more in the history, `
            + `at ${page.url()} after ${presses} presses of Back from entry ${from} `
            + `(now ${await entry()}), ${pushed} entries our page added meanwhile (history.back skips no entry); `
            + `the history starts with ${first}; the journal's own menu ${isLeft ? 'leads' : 'does not lead'} out of it`);
    },

    async 7() {
        const page = await opened('floats');
        const frame = await play(page);
        const allows = await frame.evaluate(() => document.featurePolicy.allowsFeature('picture-in-picture'));
        await frame.locator('#go').click();
        await wait(3000);
        const said = await frame.evaluate(() => document.body.dataset.said ?? 'no answer');
        await shot(page, 7);
        report(7, !allows && said !== 'floating' && said !== 'no answer', 'picture in picture is refused',
            `the screen ${allows ? 'is' : 'is not'} allowed it, its request answered "${said}"`);
    },

    async 8() {
        const page = await opened('hangs');
        const frame = await play(page);
        await frame.locator('#go').click({ noWaitAfter: true });
        await wait(2000);
        const isHung = await Promise.race([frame.evaluate(() => false).catch(() => false), wait(2000).then(() => true)]);
        const closed = await page.locator('[data-play-close]').click({ timeout: 10000 }).then(() => true, () => false);
        await wait(1000);
        await shot(page, 8);
        const isGone = await covers(page) === 0;
        report(8, isHung && closed && isGone, 'Close works while the design hangs',
            `the design ${isHung ? 'hung' : 'did not hang'}, Close ${closed && isGone ? 'closed Play' : 'did not close Play'}`);
        return { keep: true };
    },

    async 10() {
        const page = await opened('opens');
        delete sent['/play'];
        delete sent['/play/screen'];
        await play(page);
        const door = page.frames().find((one) => one.url() === `${DOOR}/play`);
        const codes = { ...sent };
        const seen = [];

        // The page's code, sent again from the journal's page as Play sends it. The answer itself is read, as a browser
        // shows the same words for a refused frame and for a door that is not there.
        const again = async (frame, action, ticket) => {
            const answered = page.waitForResponse((response) => response.url() === action
                && response.request().method() === 'POST', { timeout: 10000 }).catch(() => null);
            await frame.evaluate(([to, code]) => {
                const shown = document.createElement('iframe');
                shown.name = 'again';
                const form = document.createElement('form');
                form.method = 'post';
                form.action = to;
                form.target = 'again';
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ticket';
                input.value = code;
                form.append(input);
                document.body.append(shown, form);
                form.submit();
            }, [action, ticket]);
            const answer = await answered;
            await wait(1500);
            const child = frame.childFrames().find((one) => one.name() === 'again');
            // A frame the browser would not fill shows a page of its own, which is no screen.
            const isOwn = child && !child.url().startsWith('chrome-error://');
            const screens = isOwn ? await child.locator('h1, header').count().catch(() => 0) : 0;
            const path = new URL(action).pathname;
            if (!answer) {
                seen.push(`${path}: no answer`);
                return false;
            }
            const framing = (await answer.allHeaders())['x-frame-options'] ?? 'not set';
            const words = await answer.text().catch(() => 'not read');
            seen.push(`${path}: status ${answer.status()}, X-Frame-Options ${framing}, "${words.replace(/\s+/g, ' ').slice(0, 80)}", `
                + `${screens ? 'a screen in the frame' : 'no screen in the frame'}`);
            return answer.status() === 403 && screens === 0;
        };

        const screenRefused = Boolean(codes['/play/screen']) && await again(door, `${DOOR}/play/screen`, codes['/play/screen']);
        await page.locator('[data-play-close]').click();
        await wait(500);
        const pageRefused = Boolean(codes['/play']) && await again(page.mainFrame(), `${DOOR}/play`, codes['/play']);
        await shot(page, 10);
        report(10, pageRefused && screenRefused, 'a code sent twice gives nothing',
            seen.join('; ') || 'no code was seen going to the door');
    },
};

async function main() {
    const switches = ['--enable-speech-dispatcher', '--autoplay-policy=no-user-gesture-required'];
    const browser = await chromium(9222, switches);
    context = browser.context;
    console.log(`Chromium ${browser.version}`);
    await signIn();

    for (const number of [1, 2, 3, 4, 5, 6, 7, 8, 10]) {
        if (number === 10) console.log('--  9. a saved sign-in: not tried, as a browser with no window has no password manager');
        try {
            // A trial that hangs is a no, and the ones after it still run.
            const left = await Promise.race([trials[number](), new Promise((_, no) => {
                setTimeout(() => no(new Error("no end after two minutes")), 120000).unref();
            })]);
            if (left?.keep) continue;
        } catch (error) {
            report(number, false, 'the trial did not run', String(error.message).split('\n')[0]);
        }
        for (const page of context.pages().slice(1)) await page.close().catch(() => {});
    }

    await browser.close().catch(() => {});
    process.exit(failed ? 1 : 0);
}

main().catch((error) => { console.error(error); process.exit(1); });
