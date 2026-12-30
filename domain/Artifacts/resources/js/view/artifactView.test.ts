// @vitest-environment happy-dom
import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const page = readFileSync(resolve(".docker/web/artifact-view.html"), "utf8");
const markup = page.slice(page.indexOf("<header>"), page.indexOf("<script>"));
const script = page.slice(page.indexOf("<script>") + 8, page.indexOf("</script>"));
/** The settings of the stand-in browser, which the type of a window does not have. */
const browser = window as unknown as {
    happyDOM: { setViewport(size: object): void; settings: { handleDisabledFileLoadingAsSuccess: boolean } };
};
const secret = "a".repeat(43);
const soon = () => new Date(Date.now() + 86_400_000).toISOString();

type Listener = [EventTarget, string, EventListenerOrEventListenerObject];

const listeners: Listener[] = [];
const fetched = vi.fn<(address: string, options: { body: string }) => Promise<unknown>>();
const submitted: { action: string; ticket: string }[] = [];
let visibility = "visible";

const address = { hash: "" };
const history = {
    replaceState: vi.fn((_state: unknown, _title: string, path: string) => {
        address.hash = path.includes("#") ? path.slice(path.indexOf("#")) : "";
    }),
};

function screen(position: number, width = 1440, height = 900) {
    return { position, caption: `Screen ${position}`, width, height };
}

/** Answers every open with this display, or with this status. */
function answers(answer: number | Record<string, unknown>): void {
    fetched.mockImplementation(async () =>
        typeof answer === "number"
            ? { ok: false, status: answer }
            : {
                  ok: true,
                  status: 200,
                  json: async () => ({ kind: "design", title: "Checkout", expiresAt: soon(), ticket: "t", ...answer }),
              },
    );
}

const asked = () => fetched.mock.calls.map(([, options]) => JSON.parse(options.body).position);
const element = (id: string) => document.getElementById(id) as HTMLElement;
const settle = () => vi.advanceTimersByTimeAsync(0);

async function arrive(hash = secret, width = 320): Promise<void> {
    browser.happyDOM.setViewport({ width });
    address.hash = `#${hash}`;
    // The script gets an address of its own, and its listeners on the window are kept to take them away again.
    new Function("addEventListener", "location", "history", script)(
        (type: string, listener: EventListener) => {
            listeners.push([window, type, listener]);
            window.addEventListener(type, listener);
        },
        address,
        history,
    );
    await settle();
}

function hide(state: "hidden" | "visible"): void {
    visibility = state;
    document.dispatchEvent(new Event("visibilitychange"));
}

describe("The page a friend opens", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.clearAllMocks();
        submitted.length = 0;
        visibility = "visible";
        document.body.innerHTML = markup;
        Object.defineProperty(document, "visibilityState", { configurable: true, get: () => visibility });
        Object.defineProperty(HTMLElement.prototype, "clientWidth", { configurable: true, get: () => 320 });
        vi.stubGlobal("fetch", fetched);
        vi.spyOn(HTMLFormElement.prototype, "submit").mockImplementation(function (this: HTMLFormElement) {
            submitted.push({ action: this.action, ticket: (this.firstElementChild as HTMLInputElement).value });
        });

        const add = document.addEventListener.bind(document);

        vi.spyOn(document, "addEventListener").mockImplementation((type: string, listener: unknown) => {
            listeners.push([document, type, listener as EventListener]);
            add(type, listener as EventListener);
        });
        browser.happyDOM.settings.handleDisabledFileLoadingAsSuccess = true;
    });

    afterEach(() => {
        for (const [target, type, listener] of listeners.splice(0)) target.removeEventListener(type, listener);
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    it("takes the secret out of the address and keeps the approved size at 320 pixels, scaled from outside", async () => {
        answers({ screens: [screen(1), screen(2)] });

        await arrive();

        const frame = document.querySelector("iframe") as HTMLIFrameElement;

        expect(history.replaceState).toHaveBeenCalledWith(null, "", "/view");
        expect(address.hash).toBe("");
        expect([frame.getAttribute("width"), frame.getAttribute("height")]).toEqual(["1440", "900"]);
        expect(frame.getAttribute("sandbox")).toBe("");
        expect(frame.style.transform).toBe(`scale(${296 / 1440})`);
        expect(page).not.toMatch(/iframe\s*\{[^}]*(max-width|width:)/);
        expect(element("title").textContent).toBe("Checkout");
        expect(element("type").textContent).toBe("Shared design");
        expect(document.querySelector("input")).toBeNull();
        expect(submitted).toEqual([{ action: expect.stringContaining("/view/screen"), ticket: "t" }]);
    });

    it("turns to another screen with a fresh read, and zooms without touching the frame's size", async () => {
        answers({ screens: [screen(1), screen(2)] });
        await arrive();

        element("next").click();
        await settle();
        element("actual").click();

        expect(asked()).toEqual([1, 2]);
        expect((document.querySelector("iframe") as HTMLIFrameElement).style.transform).toBe("scale(1)");
        expect(document.querySelector("iframe")?.getAttribute("width")).toBe("1440");
    });

    it("gives a report its narrow file on a phone and its wide one on a desk, with no pager", async () => {
        answers({ kind: "report", screens: [screen(1, 390, 844), screen(2, 960, 900)] });

        await arrive(secret, 1200);

        expect(asked()).toEqual([1, 2]);
        expect(document.querySelector("iframe")?.getAttribute("width")).toBe("960");
        expect(element("pager").hidden).toBe(true);
        expect(element("type").textContent).toBe("Shared report");
    });

    it.each([
        ["", 0, "Open the link again"],
        ["short", 0, "Open the link again"],
        [secret, 404, "This link is unavailable"],
        [secret, 429, "Try again later"],
        [secret, 503, "Couldn’t load"],
    ])("says what stands in the way (%#)", async (hash, status, words) => {
        answers(status);

        await arrive(hash);

        expect(element("status").textContent).toBe(words);
        expect(element("title").textContent).toBe("");
        expect(document.querySelector("iframe")).toBeNull();
    });

    it("drops everything while hidden and reads afresh on return", async () => {
        answers({ screens: [screen(1)] });
        await arrive();

        hide("hidden");

        expect(document.querySelector("iframe")).toBeNull();
        expect(element("title").textContent).toBe("");

        hide("visible");
        await settle();

        expect(asked()).toEqual([1, 1]);
        expect(element("title").textContent).toBe("Checkout");
    });

    it("checks once after five minutes, keeps the screen, and asks to go on five minutes later", async () => {
        answers({ screens: [screen(1)] });
        await arrive();
        const frame = document.querySelector("iframe");

        await vi.advanceTimersByTimeAsync(5 * 60_000);

        expect(asked()).toEqual([1, 1]);
        expect(document.querySelector("iframe")).toBe(frame);
        expect(submitted).toHaveLength(1);

        await vi.advanceTimersByTimeAsync(20 * 60_000);

        expect(asked()).toHaveLength(2);
        expect(document.querySelector("iframe")).toBeNull();
        expect(element("continue").hidden).toBe(false);
    });

    it("clears the screen when the check finds the link ended", async () => {
        answers({ screens: [screen(1)] });
        await arrive();
        answers(404);

        await vi.advanceTimersByTimeAsync(5 * 60_000);

        expect(document.querySelector("iframe")).toBeNull();
        expect(element("status").textContent).toBe("This link is unavailable");
    });

    it("forgets the earlier link when another is pasted into the tab, also when its reply comes late", async () => {
        let late: (value: unknown) => void = () => {};
        fetched.mockImplementationOnce(() => new Promise((done) => (late = done)));
        await arrive();
        answers(404);

        address.hash = `#${"b".repeat(43)}`;
        window.dispatchEvent(new Event("hashchange"));
        await settle();
        late({ ok: true, status: 200, json: async () => ({ title: "Old", screens: [screen(1)] }) });
        await settle();

        expect(element("title").textContent).toBe("");
        expect(element("status").textContent).toBe("This link is unavailable");
    });
});
