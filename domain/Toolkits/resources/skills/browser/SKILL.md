---
name: Browser
description: "Read before you check a web page of your project on screen: its look on a wide and a phone width, clicks and console errors."
required: false
---

Look at a page you built before you call it done. This works for a project in any language.

## Picture or browser

Check these questions in order and stop at the first yes.

1. Do you only need to see how a page looks, and do you work in Docker? Call `screenshots_create` with its `address` and
   `widths` `["wide", "phone"]`. It also gives the errors. Without that tool, go on to 2.
2. Do you have to click, type or go through steps? Use the browser, as below.

No `playwright` command? In Docker, add the toolkit "Browser" to your image, as the skill Toolkits says. On your user's
machine, use a browser tool or the Playwright that is already there, and install nothing: with neither, tell your user.

## Look at a page

1. Start the project's page with its own command, in `processes_start` with the type `server`. Wait until it answers:
   `curl --silent --retry 30 --retry-delay 1 --retry-connrefused --output /dev/null http://localhost:8000`
2. Write this script as `look.js` in `${TMPDIR:-/tmp}`, with your own address:

```js
const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch();
    const sizes = [['wide', 1280, 800, false], ['phone', 390, 844, true]];

    for (const [name, width, height, isPhone] of sizes) {
        const page = await browser.newPage({ viewport: { width, height }, isMobile: isPhone, hasTouch: isPhone });
        page.on('console', (message) => message.type() === 'error' && console.log(name, message.text()));
        page.on('pageerror', (error) => console.log(name, error.message));
        page.on('requestfailed', (request) => console.log(name, 'not loaded', request.url()));
        page.on('response', (answer) => answer.status() >= 400 && console.log(name, answer.status(), answer.url()));
        await page.goto('http://localhost:8000');
        await page.screenshot({ path: `${__dirname}/${name}.png`, fullPage: true });
        await page.close();
    }

    await browser.close();
})();
```

3. Run it: `NODE_PATH="$(npm root -g)" node "${TMPDIR:-/tmp}/look.js"`
4. Open `wide.png` and `phone.png` from that folder and look at them. Look for text or buttons that are cut off,
   overlap or can't be read, for scrolling sideways on the phone, and for missing pictures or styles.
5. Click through it: before the picture, add steps such as `await page.getByRole('button', { name: 'Send' }).click();`
   or `await page.getByLabel('Email').fill('ada@example.com');`, take a picture after each, and run it again.
6. Fix what you find, run it again and look again.

## Show it and clean up

- Show a picture in the chat: `uploads_create` gives the command that sends the file. Name its `upload:id` in your
  answer.
- Stop the server with `processes_stop`, and remove the script and the pictures.
- Open only localhost and the services of your project.
