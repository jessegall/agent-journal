/**
 * Walks setup's account steps in a browser on a journal with an empty database: Welcome, the name, the email, the
 * password, two-step sign-in turned on with a code from the key, the backup codes and the end, then setup once an
 * account exists, which leads to sign-in with its note, and signing in with the password and a backup code.
 *
 *   JOURNAL_URL=http://localhost:8000 node --experimental-strip-types tools/first-account-walk/walk.ts
 *
 * The journal must have no account when it starts; the walk makes one. Each page's screenshot lands in
 * storage/first-account-walk.
 */
import { createHmac } from 'node:crypto';
import { mkdirSync } from 'node:fs';
import { chromium, type Page } from 'playwright';

const base = process.env.JOURNAL_URL ?? 'http://localhost:54700';
const shots = 'storage/first-account-walk';
const password = 'Engine-Notes-1843';
const email = `ada-${Date.now()}@example.test`;

/** The six-digit code an authenticator app shows now for the base32 key. */
function codeOf(key: string): string {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = key.replace(/\s+/g, '').toUpperCase().split('').map((letter) => alphabet.indexOf(letter).toString(2).padStart(5, '0')).join('');
    const bytes = Buffer.from(bits.match(/.{8}/g)!.map((byte) => parseInt(byte, 2)));
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const digest = createHmac('sha1', bytes).update(counter).digest();
    const offset = digest[digest.length - 1] & 0xf;
    const value = (digest.readUInt32BE(offset) & 0x7fffffff) % 1000000;

    return value.toString().padStart(6, '0');
}

async function expectTitle(page: Page, title: string, shot: string): Promise<void> {
    await page.getByRole('heading', { name: title }).waitFor();
    await page.screenshot({ path: `${shots}/${shot}.png` });
}

async function walk(): Promise<void> {
    mkdirSync(shots, { recursive: true });
    const browser = await chromium.launch();
    const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });

    await page.goto(base);
    await expectTitle(page, 'Welcome to your journal', '1-welcome');
    await page.getByRole('button', { name: 'Get started' }).click();

    await expectTitle(page, 'Hi, who are you?', '2-name');
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.getByText('Please enter your first name.').waitFor();
    await page.getByLabel('First name').fill('Ada');
    await page.getByLabel('Last name').fill('Lovelace');
    await page.getByRole('button', { name: 'Continue' }).click();

    await expectTitle(page, 'Nice to meet you, Ada', '3-email');
    await page.getByLabel('Email').fill('ada@example');
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.getByText("That doesn't look like an email address.").waitFor();
    await page.getByLabel('Email').fill(email);
    await page.getByRole('button', { name: 'Continue' }).click();

    await expectTitle(page, 'Choose a password', '4-password');
    await page.getByLabel('Password').fill('lovelace');
    await page.getByRole('button', { name: 'Create account' }).click();
    await page.getByText('That one is too easy to guess.', { exact: false }).waitFor();
    await page.getByLabel('Password').fill(password);
    await page.getByRole('button', { name: 'Create account' }).click();

    await expectTitle(page, 'Want extra security?', '5-two-step');
    await page.getByRole('button', { name: 'Turn it on' }).click();

    await expectTitle(page, 'Scan this code with your phone', '6-scan');
    const key = await page.locator('[data-account-key]').innerText();
    await page.getByLabel('Code').fill('000000');
    await page.getByRole('button', { name: 'Turn on' }).click();
    await page.getByText("That code didn't work. Try the newest one from the app.").waitFor();
    await page.getByLabel('Code').fill(codeOf(key));
    await page.getByRole('button', { name: 'Turn on' }).click();

    await expectTitle(page, 'Save your backup codes', '7-backup-codes');
    const backupCode = (await page.locator('[data-code-grid] [role=listitem]').first().innerText()).trim();
    await page.getByRole('button', { name: "I've saved them" }).click();

    await expectTitle(page, "You're all set, Ada", '8-done');

    const guest = await browser.newPage({ viewport: { width: 1280, height: 800 } });
    await guest.goto(`${base}/account-setup`);
    await expectTitle(guest, 'Welcome back', '9-setup-closed');
    await guest.getByText('This journal already has an account. Sign in to continue.').waitFor();

    await guest.getByLabel('Email').fill(email);
    await guest.getByLabel('Password').fill('wrong-password');
    await guest.getByRole('button', { name: 'Sign in' }).click();
    await guest.getByText("That email and password don't match. Please try again.").waitFor();
    await guest.screenshot({ path: `${shots}/10-sign-in-wrong.png` });
    await guest.getByLabel('Password').fill(password);
    await guest.getByRole('button', { name: 'Sign in' }).click();

    await expectTitle(guest, 'Enter your code', '11-sign-in-code');
    await guest.getByRole('button', { name: 'Use a backup code' }).click();
    await expectTitle(guest, 'Enter a backup code', '12-sign-in-backup-code');
    await guest.getByLabel('Backup code').fill(backupCode);
    await guest.getByRole('button', { name: 'Sign in' }).click();
    await guest.waitForURL((address) => !address.pathname.startsWith('/opening') && !address.pathname.startsWith('/two-factor'));
    await guest.screenshot({ path: `${shots}/13-signed-in.png` });

    await browser.close();
    console.log(`The walk passed; its pages are in ${shots}.`);
}

await walk();
