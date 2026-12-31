// @vitest-environment happy-dom
import { flushPromises, mount, type VueWrapper } from "@vue/test-utils";
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from "vitest";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { visit }, usePage: () => ({ props: {} }) }));

const { default: OverlayHost } = await import("./OverlayHost.vue");
const { historyClaimRegistry } = await import("@/framework/historyClaims");
const { overlayAddress } = await import("@shared/overlay");

const ARTIFACT = "/artifacts/01mb4bh350xyw7kdtzcyxjmps9";

/** Stands where Inertia listens: it would draw the page under the frame anew. */
const drawsAnew = vi.fn();

let host: VueWrapper;

function frames(): NodeListOf<HTMLIFrameElement> {
    return document.querySelectorAll("iframe");
}

function draft(): HTMLTextAreaElement {
    return document.querySelector("#app textarea")!;
}

function chat(): HTMLDivElement {
    return document.querySelector("#app [data-chat]")!;
}

async function open() {
    document.querySelector<HTMLAnchorElement>("#app a")!.focus();
    overlayAddress.value = ARTIFACT;
    await flushPromises();
}

function say(word: object, source = frames()[0]?.contentWindow ?? null, origin = window.location.origin) {
    window.dispatchEvent(new MessageEvent("message", { data: word, origin, source }));
}

/** The browser arrives at the entry under the one the frame took. */
function arriveBelow() {
    history.replaceState({ page: "the chat" }, "");
    window.dispatchEvent(new PopStateEvent("popstate"));
}

describe("The frame over a page", () => {
    beforeAll(() => {
        historyClaimRegistry.watchHistory();
        window.addEventListener("popstate", drawsAnew);
    });

    beforeEach(() => {
        history.replaceState({ page: "the chat" }, "");
        vi.spyOn(history, "back").mockImplementation(arriveBelow);
        document.body.innerHTML =
            `<div id="app"><div data-chat></div><textarea></textarea><a href="${ARTIFACT}">Design</a></div>`;
        draft().value = "half a sentence";
        chat().scrollTop = 420;
        host = mount(OverlayHost, { attachTo: document.body.appendChild(document.createElement("div")) });
    });

    afterEach(() => {
        host.unmount();
        vi.restoreAllMocks();
        drawsAnew.mockClear();
        visit.mockClear();
    });

    it("shows the address in a frame that has the keyboard, over a page that takes nothing", async () => {
        await open();

        expect(frames()).toHaveLength(1);
        expect(frames()[0].getAttribute("src")).toBe(ARTIFACT);
        expect(document.activeElement).toBe(frames()[0]);
        expect(document.getElementById("app")!.hasAttribute("inert")).toBe(true);
    });

    it.each([
        ["the close button or Escape in the frame", () => say({ overlay: "close" })],
        ["Back", () => arriveBelow()],
    ])("leaves the draft, the scroll and the pressed link as they were after %s", async (_way, close) => {
        await open();

        close();
        await flushPromises();

        expect(frames()).toHaveLength(0);
        expect(draft().value).toBe("half a sentence");
        expect(chat().scrollTop).toBe(420);
        expect(document.activeElement).toBe(document.querySelector("#app a"));
        expect(document.getElementById("app")!.hasAttribute("inert")).toBe(false);
        expect(drawsAnew).not.toHaveBeenCalled();
        expect(visit).not.toHaveBeenCalled();
    });

    it("leaves no frame behind, and so no connection of one, after twenty", async () => {
        for (let opened = 0; opened < 20; opened++) {
            await open();
            expect(frames()).toHaveLength(1);
            say({ overlay: "close" });
            await flushPromises();
        }

        expect(frames()).toHaveLength(0);
        expect(history.back).toHaveBeenCalledTimes(20);
    });

    it("goes where the frame says, in place of the step it took", async () => {
        await open();

        say({ overlay: "go", href: "/chats/1", isOwnPage: false });
        await flushPromises();

        expect(frames()).toHaveLength(0);
        expect(visit).toHaveBeenCalledWith("/chats/1", { replace: true, headers: {} });
    });

    it("hears only its own frame, from the journal's own address", async () => {
        await open();

        say({ overlay: "close" }, window);
        say({ overlay: "close" }, frames()[0].contentWindow, "null");
        say({ overlay: "close" }, frames()[0].contentWindow, "http://127.0.0.1:54710");
        await flushPromises();

        expect(frames()).toHaveLength(1);
    });
});
