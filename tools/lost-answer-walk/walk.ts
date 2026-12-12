/**
 * Walks a question card whose reply is lost after the server got it: the card says the answer awaits confirmation, a
 * second send is blocked, Check result asks the write receipt and replays the same Idempotency-Key and body, and the
 * answer shows once. Walked for an open choice question and an open text question, each in a fresh context.
 *
 *   JOURNAL_URL=http://localhost:54700 JOURNAL_EMAIL=ada@example.test JOURNAL_PASSWORD=... \
 *       CHOICE_QUESTION_URL=http://localhost:54700/chat/... TEXT_QUESTION_URL=http://localhost:54700/chat/... \
 *       node --experimental-strip-types tools/lost-answer-walk/walk.ts
 */
import assert from "node:assert/strict";
import { type Browser, chromium, type Locator, type Page, type Request } from "playwright";
import { assertCleanConsole, ownerPage, required } from "../walk-session/session.ts";

const QUESTION_ANSWER_PATH = /\/chat\/questions\/answer$/;
const RECEIPT_PATH = /\/writes\/receipts\/([A-Za-z0-9-]+)$/;
const AWAITING = "The answer is awaiting confirmation.";

const choiceUrl = required("CHOICE_QUESTION_URL");
const textUrl = required("TEXT_QUESTION_URL");

/** One answer that went to the server: its key and its body. */
type Sent = { key: string; body: string };

/** Loses the reply of the first answer after the server has handled it; later sends go through untouched. */
async function loseFirstReply(page: Page): Promise<Sent[]> {
    const sent: Sent[] = [];
    let isFirst = true;

    await page.route(QUESTION_ANSWER_PATH, async (route) => {
        const request: Request = route.request();
        sent.push({ key: request.headers()["idempotency-key"] ?? "", body: request.postData() ?? "" });
        if (!isFirst) {
            await route.continue();
            return;
        }
        isFirst = false;
        await route.fetch();
        await route.abort("internetdisconnected");
    });

    return sent;
}

/** The first open question card whose answer controls match the given locator. */
function openCard(page: Page, control: Locator): Locator {
    return page.locator('[aria-label^="Question from"]').filter({ has: control }).first();
}

/**
 * Sends the answer, loses the reply, and walks the recovery: the card names the wait, blocks a second send, and Check
 * result replays the same key and body through the receipt so the answer shows once.
 */
async function walkLostReply(
    browser: Browser,
    errors: string[],
    url: string,
    describe: string,
    questionAnswerOf: (card: Locator) => Promise<string>,
    send: (card: Locator, questionAnswer: string) => Promise<void>,
    blockedSend: (card: Locator) => Locator,
    changeDraft: (card: Locator) => Promise<void>,
    control: (page: Page) => Locator,
): Promise<void> {
    const page = await ownerPage(browser, errors);
    const sent = await loseFirstReply(page);
    const receiptKeys: string[] = [];
    page.on("request", (request) => {
        const match = RECEIPT_PATH.exec(new URL(request.url()).pathname);
        if (match && request.method() === "GET") receiptKeys.push(match[1]);
    });

    await page.goto(url);
    const card = openCard(page, control(page));
    await card.waitFor({ state: "visible" });
    const questionAnswer = await questionAnswerOf(card);
    // Earlier walks leave replied cards with the same answer, so only the answers shown since this send count.
    const shown = page.locator("p").filter({ hasText: `Answer: ${answer}` });
    const shownBefore = await shown.count();
    await send(card, questionAnswer);

    await card.getByText(AWAITING).waitFor({ state: "visible" });
    await card.getByRole("button", { name: "Check result" }).waitFor({ state: "visible" });
    assert.equal(sent.length, 1, `${describe}: one answer went out.`);
    await blockedSend(card).click({ force: true });
    assert.equal(sent.length, 1, `${describe}: a second send while the reply is unconfirmed sends nothing.`);
    await changeDraft(card);
    assert.equal(sent.length, 1, `${describe}: editing the draft sends nothing either.`);

    const replayed = page.waitForResponse((response) => QUESTION_ANSWER_PATH.test(new URL(response.url()).pathname));
    await card.getByRole("button", { name: "Check result" }).click();
    await replayed;
    await shown.nth(shownBefore).waitFor({ state: "visible" });

    assert.deepEqual(receiptKeys, [sent[0].key], `${describe}: Check result asks the receipt of the original key.`);
    assert.equal(sent.length, 2, `${describe}: Check result replays the answer once.`);
    assert.equal(sent[1].key, sent[0].key, `${describe}: the replay keeps the Idempotency-Key.`);
    assert.equal(sent[1].body, sent[0].body, `${describe}: the replay keeps the original body, not the edited draft.`);

    assert.equal(await shown.count(), shownBefore + 1, `${describe}: the answer appears once.`);
    assert.equal(await page.getByText(AWAITING).count(), 0, `${describe}: the wait notice is gone.`);
    await page.context().close();
}

async function walk(): Promise<void> {
    const browser = await chromium.launch();
    const errors: string[] = [];

    try {
        const choices = (card: Locator): Locator => card.getByRole("group", { name: "Choices" }).getByRole("button");
        await walkLostReply(
            browser,
            errors,
            choiceUrl,
            "Choice question",
            async (card) => (await choices(card).first().innerText()).trim(),
            async (card, questionAnswer) => {
                await card.getByRole("button", { name: questionAnswer, exact: true }).click();
            },
            (card) => choices(card).first(),
            async (card) => {
                assert.equal(await choices(card).first().isDisabled(), true, "Choice question: every choice is disabled.");
            },
            (page) => page.getByRole("group", { name: "Choices" }),
        );

        const draft = "The first words of the answer";
        await walkLostReply(
            browser,
            errors,
            textUrl,
            "Text question",
            async (card) => {
                await card.getByLabel("Your answer").fill(draft);
                return draft;
            },
            async (card) => {
                await card.getByRole("button", { name: "Answer", exact: true }).click();
            },
            (card) => card.getByRole("button", { name: "Answer", exact: true }),
            async (card) => {
                await card.getByLabel("Your answer").fill(`${draft}, edited after the loss`);
                assert.equal(
                    await card.getByRole("button", { name: "Answer", exact: true }).isDisabled(),
                    true,
                    "Text question: the Answer button stays disabled while the first send is unconfirmed.",
                );
            },
            (page) => page.getByLabel("Your answer"),
        );
    } finally {
        await browser.close();
    }

    assertCleanConsole(errors);
    console.log("Lost answer walk passed.");
}

await walk();
