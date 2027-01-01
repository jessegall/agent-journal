'use strict';
// Chromium started by hand, so none of the switches an automation adds changes what it sends. The lock walk and the
// trials of Play (tests/Play) start it the same way.
const fs = require('fs');
const { spawn } = require('child_process');

const wait = (ms) => new Promise((ok) => setTimeout(ok, ms));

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

// Two presses at one place, a moment apart. Neither is waited on for long: a press that takes away the frame under the
// pointer is sometimes never answered.
async function pressTwice(page, x, y) {
    const first = page.mouse.click(x, y).catch(() => {});
    await wait(150);
    const second = page.mouse.click(x, y).catch(() => {});
    await Promise.race([Promise.all([first, second]), wait(3000)]);
}

module.exports = { chromium, wait, pressTwice };
