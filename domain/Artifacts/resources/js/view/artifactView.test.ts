// @vitest-environment happy-dom
import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

const page = readFileSync(resolve(".docker/web/artifact-view.html"), "utf8");
const markup = page.slice(page.indexOf("<header>"), page.indexOf("<script>"));
const script = page.slice(page.indexOf("<script>") + 8, page.indexOf("</script>"));
const secret = "a".repeat(43);
const soon = () => new Date(Date.now() + 86_400_000).toISOString();

type Listener = [EventTarget, string, EventListenerOrEventListenerObject];

const listeners: Listener[] = [];
const browser = window as unknown as {
    happyDOM: {
        setViewport: (size: { width: number }) => void;
        settings: { handleDisabledFileLoadingAsSuccess: boolean };
    };
};
const fetched = vi.fn<(address: string, options: { body: string }) => Promise<unknown>>();
const submitted: { action: string; ticket: string }[] = [];
let visibility = "visible";

const address = { hash: "" };
const history = { replaceState: vi.fn(), pushState: vi.fn() };

/** What the page watches to see which pictures of the strip are in sight. */
const watched: { see: (entries: { target: Element; isIntersecting: boolean }[]) => void }[] = [];

class Sight {
    constructor(see: (entries: { target: Element; isIntersecting: boolean }[]) => void) {
        watched.push({ see });
    }

    observe(): void {}

    unobserve(): void {}

    disconnect(): void {}
}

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
const openFrame = () => document.querySelector("#stage iframe") as HTMLIFrameElement;
const press = (key: string) => window.dispatchEvent(new KeyboardEvent("keydown", { key }));

/** Brings every screen of the strip in sight. */
function scrollStrip(): void {
    const items = [...document.querySelectorAll("#screens > li")];
    watched.at(-1)?.see(items.map((target) => ({ target, isIntersecting: true })));
}

function pointAt(type: string, points: { clientX: number; clientY: number }[], left = 0): void {
    const event = new Event(type, { cancelable: true });
    Object.assign(event, { touches: points.slice(0, points.length - left), changedTouches: points });
    element("stage").dispatchEvent(event);
}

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
        document.body.className = "";
        document.documentElement.className = "";
        watched.length = 0;
        Object.defineProperty(HTMLElement.prototype, "clientWidth", { configurable: true, get: () => 320 });
        Object.defineProperty(HTMLElement.prototype, "clientHeight", { configurable: true, get: () => 600 });
        vi.stubGlobal("fetch", fetched);
        vi.stubGlobal("IntersectionObserver", Sight);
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
        vi.unstubAllGlobals();
        vi.useRealTimers();
    });

    it("keeps the approved size at 320 pixels, scaled from outside, in a frame with no rights", async () => {
        answers({ version: 3, screens: [screen(1), screen(2)] });

        await arrive();

        const frame = openFrame();

        expect([frame.getAttribute("width"), frame.getAttribute("height")]).toEqual(["1440", "900"]);
        expect(frame.getAttribute("sandbox")).toBe("");
        expect(frame.style.transform).toBe(`scale(${304 / 1440})`);
        expect(page).not.toMatch(/iframe\s*\{[^}]*(max-width|width:)/);
        expect(element("title").textContent).toBe("Checkout");
        expect(element("version").textContent).toBe("Version 3");
        expect(element("type").textContent).toBe("Design");
        expect(element("lock").hidden).toBe(true);
        expect(document.querySelectorAll("input:not(#password, #name-field)")).toHaveLength(0);
        expect(submitted).toEqual([{ action: expect.stringContaining("/view/screen"), ticket: "t" }]);
    });

    it("keeps the link in the address, so a refresh and Back show the same screen", async () => {
        answers({ screens: [screen(1)] });

        await arrive();
        await arrive();

        const back = Object.assign(new Event("pageshow"), { persisted: true });
        window.dispatchEvent(new Event("pagehide"));
        window.dispatchEvent(back);
        await settle();

        expect(address.hash).toBe(`#${secret}`);
        expect([history.replaceState, history.pushState].map((change) => change.mock.calls)).toEqual([[], []]);
        expect(openFrame().getAttribute("aria-label")).toBe("Screen 1");
        expect(script).not.toMatch(/localStorage|sessionStorage|document\.cookie/);
    });

    it("turns to another screen with a fresh read, and zooms without touching the frame's size", async () => {
        answers({ screens: [screen(1), screen(2)] });
        await arrive();

        element("next").click();
        await settle();
        element("actual").click();

        expect(asked()).toEqual([1, 2]);
        expect(element("position").textContent).toBe("2 of 2");
        expect(openFrame().style.transform).toBe("scale(1)");
        expect(openFrame().getAttribute("width")).toBe("1440");
    });

    it("gives a report its narrow file on a phone and its wide one on a desk, with no pager", async () => {
        answers({ kind: "report", screens: [screen(1, 390, 844), screen(2, 960, 900)] });

        await arrive(secret, 1200);

        expect(asked()).toEqual([1, 2]);
        expect(document.querySelector("iframe")?.getAttribute("width")).toBe("960");
        expect(element("pager").hidden).toBe(true);
        expect(element("strip").hidden).toBe(true);
        expect(element("type").textContent).toBe("Report");
    });

    it("gives a page to read the whole stage, with no zoom or pages, and says no agent made it", async () => {
        answers({ kind: "reader", title: "Friday delivery", screens: [{ position: 1, caption: "Friday delivery" }] });

        await arrive(secret, 1440);
        element("actual").click();
        press("+");

        const frame = openFrame();

        expect(document.body.classList.contains("is-reader")).toBe(true);
        expect([frame.getAttribute("width"), frame.getAttribute("height"), frame.style.transform]).toEqual([
            "100%",
            "100%",
            "",
        ]);
        expect(frame.getAttribute("sandbox")).toBe("");
        expect([element("tools").hidden, element("full").hidden, element("strip").hidden]).toEqual([true, true, true]);
        expect(element("type").textContent).toBe("Document");
        expect(element("number").hidden).toBe(true);
        expect(element("warning").textContent).toBe("Never enter passwords");
        expect(element("comment-switch").hidden).toBe(true);
    });

    it.each([
        ["", 0, "Open the link again"],
        ["short", 0, "Open the link again"],
        [secret, 404, "Link unavailable"],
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

    it("asks for a password a link needs, and sends what it gives in place of it", async () => {
        const fetcher = vi.fn(async () => ({ ok: false, status: 401, json: async () => ({}) }));
        vi.stubGlobal("fetch", fetcher);
        await arrive();

        expect(element("lock").hidden).toBe(false);

        (element("password") as HTMLInputElement).value = "abcd-efgh";
        element("unlock").click();

        await vi.waitFor(() => expect(fetcher).toHaveBeenCalledTimes(2));

        const sent = JSON.parse(String((fetcher.mock.calls[1] as unknown as [string, RequestInit])[1].body));

        expect(sent.password).toMatch(/^[0-9a-f]{64}$/);
        expect(element("status").textContent).toBe("Incorrect password");
        expect(element("password").getAttribute("aria-invalid")).toBe("true");
    });

    it("leaves the password step open after too many tries, without calling the password wrong", async () => {
        answers(401);
        await arrive();
        answers(429);

        (element("password") as HTMLInputElement).value = "abcd-efgh";
        element("unlock").click();

        await vi.waitFor(() => expect(element("status").textContent).toBe("Try again later"));

        expect(element("lock").hidden).toBe(false);
        expect(element("password").getAttribute("aria-invalid")).toBe("false");
    });

    it("says no end and never clears by itself for a link that never ends", async () => {
        answers({ screens: [screen(1)], expiresAt: null });
        await arrive();

        expect(element("expires").textContent).toBe("");

        await vi.advanceTimersByTimeAsync(5 * 60_000);

        expect(document.querySelector("iframe")).not.toBeNull();
    });

    it("clears the screen when the check finds the link ended", async () => {
        answers({ screens: [screen(1)] });
        await arrive();
        answers(404);

        await vi.advanceTimersByTimeAsync(5 * 60_000);

        expect(document.querySelector("iframe")).toBeNull();
        expect(element("status").textContent).toBe("Link unavailable");
    });

    it("offers a comment only on a link that takes them, and sends it with a ticket of its own", async () => {
        answers({ screens: [screen(1)] });
        await arrive();

        expect(element("comment-switch").hidden).toBe(true);

        answers({ screens: [screen(1)], comments: true });
        hide("hidden");
        hide("visible");
        await settle();
        element("comment-switch").click();

        expect(element("note").hidden).toBe(false);

        (element("name-field") as HTMLInputElement).value = "Noa";
        (element("words") as HTMLTextAreaElement).value = "Nice";
        fetched.mockClear();
        fetched.mockImplementation(async (path) => ({
            ok: true,
            status: 200,
            json: async () => (path === "/view/open" ? { ticket: "c" } : { sent: true }),
        }));

        element("send").click();
        await settle();

        const sent = fetched.mock.calls.map(([path, options]) => [path, JSON.parse(options.body)]);

        expect(sent).toEqual([
            ["/view/open", { secret, position: 1, comment: true }],
            ["/view/comment", { ticket: "c", name: "Noa", text: "Nice" }],
        ]);
        expect(element("sent").textContent).toBe("Sent");
        expect((element("words") as HTMLTextAreaElement).value).toBe("");
    });

    it.each([
        [{ closed: true }, 200, "Comments are closed"],
        [{}, 429, "Try again later"],
        [{}, 503, "Couldn’t send"],
    ])("keeps the words that were not sent (%#)", async (answer, status, words) => {
        answers({ screens: [screen(1)], comments: true });
        await arrive();
        (element("name-field") as HTMLInputElement).value = "Noa";
        (element("words") as HTMLTextAreaElement).value = "Nice";
        fetched.mockImplementation(async () => ({ ok: status === 200, status, json: async () => answer }));

        element("send").click();
        await settle();

        expect(element("sent").textContent).toBe(words);
        expect((element("words") as HTMLTextAreaElement).value).toBe("Nice");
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
        expect(element("status").textContent).toBe("Link unavailable");
    });

    it("says a link expired once its own time has passed", async () => {
        answers({ screens: [screen(1)], expiresAt: new Date(Date.now() + 60_000).toISOString() });
        await arrive();

        await vi.advanceTimersByTimeAsync(60_000);

        expect(openFrame()).toBeNull();
        expect(element("status").textContent).toBe("Link expired");
    });

    it("says it is offline, and loads by itself once the network is back", async () => {
        const network = vi.spyOn(navigator, "onLine", "get").mockReturnValue(false);
        fetched.mockRejectedValue(new TypeError("no network"));
        await arrive();

        expect(element("status").textContent).toBe("Offline");
        expect(element("retry").hidden).toBe(false);

        network.mockReturnValue(true);
        answers({ screens: [screen(1)] });
        window.dispatchEvent(new Event("online"));
        await settle();

        expect(openFrame()).not.toBeNull();
    });

    it("draws the pictures of the strip one after another, after the open screen", async () => {
        answers({ screens: [screen(1), screen(2), screen(3)] });
        await arrive();
        const pictures = () => document.querySelectorAll("#screens iframe");

        scrollStrip();
        await settle();
        expect(pictures()).toHaveLength(1);

        pictures()[0].dispatchEvent(new Event("load"));
        await settle();
        expect(pictures()).toHaveLength(2);

        pictures()[1].dispatchEvent(new Event("load"));
        await settle();

        expect(asked()).toEqual([1, 1, 2, 3]);
        expect([...pictures()].every((frame) => frame.getAttribute("sandbox") === "")).toBe(true);
    });

    it("keeps the open screen when a picture of the strip is refused, and asks for no other for a while", async () => {
        answers({ screens: [screen(1), screen(2)] });
        await arrive();
        answers(429);

        scrollStrip();
        await settle();
        openFrame().dispatchEvent(new Event("load"));
        await settle();

        expect(asked()).toEqual([1, 1]);
        expect(openFrame()).not.toBeNull();
        expect(document.querySelectorAll("#screens iframe")).toHaveLength(0);
    });

    it("opens the screen pressed in the strip and marks it, with the pictures left as they are", async () => {
        answers({ screens: [screen(1), screen(2)] });
        await arrive();
        const items = [...document.querySelectorAll("#screens > li")];

        items[1].querySelector("button")?.click();
        await settle();

        expect(openFrame().getAttribute("aria-label")).toBe("Screen 2");
        expect([...document.querySelectorAll("#screens > li")]).toEqual(items);
        expect(items.map((item) => item.querySelector("[aria-current=true]") !== null)).toEqual([false, true]);
    });

    it("fills the window where a browser gives no full screen, and leaves it with Escape", async () => {
        answers({ screens: [screen(1), screen(2)] });
        await arrive();
        document.documentElement.requestFullscreen = vi.fn(async () => Promise.reject(new TypeError("refused")));

        press("f");
        await settle();

        expect(document.body.classList.contains("is-full")).toBe(true);
        expect(element("leave").hidden).toBe(false);

        press("Escape");

        expect(document.body.classList.contains("is-full")).toBe(false);
        expect(element("leave").hidden).toBe(true);
    });

    it("is dark as the system of the visitor is, until they switch", async () => {
        const system = Object.assign(new EventTarget(), { matches: true });
        vi.stubGlobal("matchMedia", () => system);
        answers({ screens: [screen(1)] });
        const isDark = () => document.documentElement.classList.contains("dark");
        await arrive();

        expect(isDark()).toBe(true);

        system.matches = false;
        system.dispatchEvent(new Event("change"));
        expect(isDark()).toBe(false);

        element("theme").click();
        system.dispatchEvent(new Event("change"));
        expect(isDark()).toBe(true);
    });

    it("zooms with a pinch of the trackpad or of two fingers, and scrolls with a plain wheel", async () => {
        answers({ screens: [screen(1)] });
        await arrive();
        const fitted = openFrame().style.transform;
        const wheel = (ctrlKey: boolean) =>
            Object.assign(new Event("wheel", { cancelable: true }), { deltaY: -20, ctrlKey, clientX: 0, clientY: 0 });

        element("stage").dispatchEvent(wheel(false));
        expect(openFrame().style.transform).toBe(fitted);

        element("actual").click();
        element("stage").dispatchEvent(wheel(true));
        expect(element("scale").textContent).toBe("122%");

        element("actual").click();
        pointAt("touchstart", [
            { clientX: 100, clientY: 100 },
            { clientX: 200, clientY: 100 },
        ]);
        pointAt("touchmove", [
            { clientX: 50, clientY: 100 },
            { clientX: 250, clientY: 100 },
        ]);
        expect(element("scale").textContent).toBe("200%");
    });

    it("turns with a swipe sideways, never with one that goes down", async () => {
        answers({ screens: [screen(1), screen(2)] });
        await arrive();

        pointAt("touchstart", [{ clientX: 300, clientY: 100 }]);
        pointAt("touchend", [{ clientX: 220, clientY: 300 }], 1);
        await settle();
        expect(asked()).toEqual([1]);

        pointAt("touchstart", [{ clientX: 300, clientY: 100 }]);
        pointAt("touchend", [{ clientX: 180, clientY: 110 }], 1);
        await settle();
        expect(asked()).toEqual([1, 2]);
    });
});

describe("Play on the page a friend opens", () => {
    const windows = new WeakMap<Element, { postMessage: ReturnType<typeof vi.fn> }>();
    const windowOf = (frame: Element) => {
        const known = windows.get(frame) ?? { postMessage: vi.fn() };
        windows.set(frame, known);
        return known;
    };
    const activation = { isActive: false };

    const playsIn = (...brands: [string, string][]) =>
        Object.defineProperty(navigator, "userAgentData", {
            configurable: true,
            get: () => ({ brands: brands.map(([brand, version]) => ({ brand, version })) }),
        });
    const trialFrames = () => [...document.querySelectorAll<HTMLIFrameElement>("iframe[src^='/view/trial/']")];
    const playFrame = () => document.querySelector<HTMLIFrameElement>(".box.playing iframe");
    const hear = (source: unknown, data: unknown) => {
        const event = new Event("message");
        Object.defineProperties(event, { source: { value: source }, data: { value: data } });
        window.dispatchEvent(event);
    };
    const proven = { isCalled: false, isPeered: false, origin: "null" };

    const gotOut = { isCalled: true, isPeered: true, origin: "null" };

    /** Answers both trial frames as given. */
    async function trialSays(walled: Record<string, unknown> = proven, opened = gotOut): Promise<void> {
        const [open, shut] = trialFrames();
        hear(windowOf(open), opened);
        hear(windowOf(shut), walled);
        await settle();
    }

    async function offered(extra: Record<string, unknown> = {}): Promise<void> {
        answers({ plays: true, screens: [screen(1, 960, 900), screen(2, 960, 900)], ...extra });
        await arrive();
    }

    async function playsNow(): Promise<void> {
        await offered();
        element("play").click();
        await trialSays();
        playFrame()?.dispatchEvent(new Event("load"));
    }

    beforeEach(() => {
        vi.useFakeTimers();
        vi.clearAllMocks();
        submitted.length = 0;
        visibility = "visible";
        activation.isActive = false;
        document.body.innerHTML = markup;
        document.body.className = "";
        Object.defineProperty(document, "visibilityState", { configurable: true, get: () => visibility });
        Object.defineProperty(HTMLElement.prototype, "clientWidth", { configurable: true, get: () => 320 });
        Object.defineProperty(HTMLElement.prototype, "clientHeight", { configurable: true, get: () => 600 });
        Object.defineProperty(HTMLIFrameElement.prototype, "contentWindow", {
            configurable: true,
            get(this: Element) {
                return windowOf(this);
            },
        });
        Object.defineProperty(navigator, "userActivation", { configurable: true, get: () => activation });
        playsIn(["Chromium", "158"]);
        vi.stubGlobal("fetch", fetched);
        vi.stubGlobal("IntersectionObserver", Sight);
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
        Reflect.deleteProperty(navigator, "userAgentData");
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
        vi.useRealTimers();
    });

    const played = () => submitted.filter(({ action }) => action.includes("/view/play"));

    it("offers Play only in a Chromium from 158, and runs nothing before the press", async () => {
        playsIn(["Chromium", "157"]);
        await offered();
        expect(element("play").hidden).toBe(true);

        playsIn(["Chromium", "160"]);
        await offered();

        expect(element("play").hidden).toBe(false);
        expect(element("play-note").textContent).toBe("Runs an agent’s code · May flash");
        expect(trialFrames()).toHaveLength(0);
        expect(played()).toHaveLength(0);
    });

    it("sends the design into a sealed frame once the trial passed and the press is over", async () => {
        await offered();
        activation.isActive = true;
        element("play").click();
        await settle();

        expect(trialFrames().map((frame) => frame.getAttribute("sandbox"))).toEqual([null, null]);
        expect(element("play-note").textContent).toBe("Loading…");

        await trialSays();
        expect(played()).toHaveLength(0);

        activation.isActive = false;
        await vi.advanceTimersByTimeAsync(200);

        const frame = playFrame() as HTMLIFrameElement;
        expect(played()).toEqual([{ action: expect.stringContaining("/view/play"), ticket: "t" }]);
        expect(frame.getAttribute("sandbox")).toBe("allow-scripts");
        expect(frame.getAttribute("inert")).toBe("");
        expect(frame.referrerPolicy).toBe("no-referrer");
        expect(frame.hasAttribute("allow")).toBe(false);
        expect([frame.getAttribute("width"), frame.getAttribute("height")]).toEqual(["960", "900"]);
        expect(frame.closest(".box")?.classList.contains("scrolls")).toBe(false);
        expect(page).toMatch(/\.box iframe \{ pointer-events: none; \}/);
        expect(element("stop").hidden).toBe(false);
        expect(element("warning").textContent).toBe("Created by an agent · Never enter passwords");
        expect(document.body.classList.contains("is-playing")).toBe(true);
    });

    it("waits out a press made while the server is asked, and asks anew for a ticket kept too long", async () => {
        await offered();
        element("play").click();
        await settle();
        activation.isActive = true;
        await trialSays();
        expect(played()).toHaveLength(0);
        const asked = fetched.mock.calls.length;

        await vi.advanceTimersByTimeAsync(30_000);
        expect(played()).toHaveLength(0);

        activation.isActive = false;
        await vi.advanceTimersByTimeAsync(200);

        expect(fetched.mock.calls.length).toBe(asked + 1);
        expect(played()).toHaveLength(1);
    });

    it("asks anew for a ticket whose answer was long under way", async () => {
        await offered();
        element("play").click();
        await settle();
        const answered = fetched.getMockImplementation()!;
        fetched.mockImplementationOnce((...given) => {
            vi.setSystemTime(Date.now() + 26_000);
            return answered(...given);
        });
        const asked = fetched.mock.calls.length;

        await trialSays();

        expect(fetched.mock.calls.length).toBe(asked + 2);
        expect(played()).toHaveLength(1);
    });

    it.each([
        ["the walled frame calls out", { ...proven, isCalled: true }, gotOut],
        ["the walled frame gets out by WebRTC", { ...proven, isPeered: true }, gotOut],
        ["the walled frame has an origin", { ...proven, origin: "https://journal.example" }, gotOut],
        ["the open frame could not call", proven, { ...gotOut, isCalled: false }],
        ["the open frame got nowhere by WebRTC", proven, { ...gotOut, isPeered: false }],
    ])("does not play when %s", async (_, walled, opened) => {
        await offered();
        element("play").click();
        await settle();
        await trialSays(walled, opened);

        expect(played()).toHaveLength(0);
        expect(element("play-note").textContent).toBe("Can’t play in this browser");
        expect(trialFrames()).toHaveLength(0);
    });

    it("does not play when a trial frame stays silent", async () => {
        await offered();
        element("play").click();
        await vi.advanceTimersByTimeAsync(8000);

        expect(played()).toHaveLength(0);
        expect(element("play-note").textContent).toBe("Can’t play in this browser");
    });

    it("stops when the design takes the keyboard, and plays on when something else does", async () => {
        await playsNow();
        const focused = vi.spyOn(document, "activeElement", "get").mockReturnValue(document.body);

        window.dispatchEvent(new Event("blur"));
        await vi.advanceTimersByTimeAsync(10);
        expect(playFrame()).not.toBeNull();

        focused.mockReturnValue(playFrame() as HTMLIFrameElement);
        window.dispatchEvent(new Event("blur"));
        await vi.advanceTimersByTimeAsync(10);
        expect(playFrame()).toBeNull();
    });

    it("stops with Escape while a comment is typed, and leaves the other keys to the field", async () => {
        await playsNow();
        const typed = (key: string) =>
            element("words").dispatchEvent(new KeyboardEvent("keydown", { key, bubbles: true }));

        typed("f");
        expect(playFrame()).not.toBeNull();

        typed("Escape");
        await settle();
        expect(playFrame()).toBeNull();
    });

    it("stops at once when the design takes the focus, and gives it back to the field that had it", async () => {
        await playsNow();
        element("words").dispatchEvent(new FocusEvent("focusin", { bubbles: true }));
        const given = vi.spyOn(element("words"), "focus");
        vi.spyOn(document, "activeElement", "get").mockReturnValue(playFrame() as HTMLIFrameElement);

        window.dispatchEvent(new Event("blur"));

        expect(playFrame()).toBeNull();
        expect(given).toHaveBeenCalled();
    });

    it("reads nothing a design sends long after a press it passed on", async () => {
        await playsNow();
        const read = vi.fn(() => "screen:2");
        const sent = new MessageEvent("message");

        Object.defineProperties(sent, {
            data: { get: read },
            source: { value: windowOf(playFrame() as HTMLIFrameElement) },
        });
        window.dispatchEvent(sent);

        expect(read).not.toHaveBeenCalled();
    });

    it("hears only a screen of the link, from that frame, just after a press it passed on", async () => {
        await playsNow();
        const design = windowOf(playFrame() as HTMLIFrameElement);
        const press = () => document.querySelector(".hands")?.dispatchEvent(new PointerEvent("pointerdown"));

        hear(design, "screen:2");
        expect(element("position").textContent).toBe("1 of 2");

        press();
        for (const word of ["screen:3", "screen:0", "closed", "artifact:x", { screen: 2 }]) hear(design, word);
        hear({}, "screen:2");
        expect(element("position").textContent).toBe("1 of 2");

        vi.setSystemTime(Date.now() + 1100);
        hear(design, "screen:2");
        expect(element("position").textContent).toBe("1 of 2");

        press();
        hear(design, "screen:2");
        expect(element("position").textContent).toBe("2 of 2");
        expect(design.postMessage.mock.calls.map(([sent]) => Object.keys(sent).sort())).toEqual([
            ["dx", "dy", "type", "x", "y"],
            ["dx", "dy", "type", "x", "y"],
        ]);
    });

    it.each([
        ["Stop", () => element("stop").click()],
        ["Escape", () => press("Escape")],
        ["a hidden tab", () => hide("hidden")],
        ["ten minutes without a visit", () => vi.advanceTimersByTimeAsync(10 * 60 * 1000)],
    ])("takes the design away on %s and shows no design again by itself", async (_, end) => {
        const cancel = vi.fn();
        vi.stubGlobal("speechSynthesis", { cancel });
        await playsNow();

        await end();
        await settle();
        hide("visible");
        await settle();

        expect(playFrame()).toBeNull();
        expect(document.body.classList.contains("is-playing")).toBe(false);
        expect(element("stop").hidden).toBe(true);
        expect(played()).toHaveLength(1);
        expect(cancel).toHaveBeenCalled();
    });

    it("keeps the line and Stop in full screen, where the tools are never see-through", () => {
        expect(page).toContain("body.is-full.is-playing #line { display: flex;");
        expect(page).toContain("body.is-full.is-playing #tools { opacity: 1; }");
    });
});
