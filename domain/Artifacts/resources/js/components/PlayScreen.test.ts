// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import PlayScreen from "./PlayScreen.vue";

const DOOR = "http://127.0.0.1:54710/play";

function mounted() {
    const sent: { ticket: string; target: string }[] = [];

    vi.spyOn(HTMLFormElement.prototype, "submit").mockImplementation(function (this: HTMLFormElement) {
        sent.push({ ticket: this.querySelector("input")!.value, target: this.target });
    });

    const screen = mount(PlayScreen, { attachTo: document.body, props: { door: DOOR, ticket: "abc" } });

    return { screen, sent };
}

function frame(): HTMLIFrameElement {
    return document.querySelector("[data-play-frame]")!;
}

function hear(data: unknown, origin: string, source: MessageEventSource | null) {
    window.dispatchEvent(new MessageEvent("message", { data, origin, source }));
}

describe("A playing design over the window", () => {
    beforeEach(() => vi.useFakeTimers());

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
        document.body.innerHTML = "";
    });

    it("sends the ticket to the door into its own frame", () => {
        const { screen, sent } = mounted();

        expect(sent).toEqual([{ ticket: "abc", target: frame().getAttribute("name") }]);
        expect(document.querySelector("[data-play-form]")!.getAttribute("action")).toBe(DOOR);
        screen.unmount();
    });

    it("lets the frame run scripts and forms under its own address, and nothing more", () => {
        const { screen } = mounted();

        expect(frame().getAttribute("sandbox")).toBe("allow-scripts allow-same-origin allow-forms");
        expect(frame().hasAttribute("allow")).toBe(false);
        expect(frame().hasAttribute("allowfullscreen")).toBe(false);
        screen.unmount();
    });

    it("keeps its way out outside the frame, for the key and for the button", async () => {
        const { screen } = mounted();
        const close = document.querySelector<HTMLButtonElement>("[data-play-close]")!;

        expect(frame().contains(close)).toBe(false);

        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));
        close.click();

        expect(screen.emitted("close")).toHaveLength(2);
        screen.unmount();
    });

    it("hears its words only from its own frame and only from the door", async () => {
        const { screen } = mounted();
        const own = frame().contentWindow;

        hear("closed", "http://elsewhere.test", own);
        hear("closed", "null", own);
        hear("closed", "http://127.0.0.1:54710", window);
        hear("open-something", "http://127.0.0.1:54710", own);

        expect(screen.emitted("close")).toBeUndefined();

        hear("closed", "http://127.0.0.1:54710", own);
        await vi.advanceTimersByTimeAsync(600);

        expect(screen.emitted("close")).toHaveLength(1);
        screen.unmount();
    });

    it("takes the frame away at once on closed, and still every press and key for a moment", async () => {
        const { screen } = mounted();
        const shortcut = vi.fn();
        window.addEventListener("keydown", shortcut);

        hear("closed", "http://127.0.0.1:54710", frame().contentWindow);
        await screen.vm.$nextTick();
        const key = new KeyboardEvent("keydown", { key: "Enter", cancelable: true });
        document.body.dispatchEvent(Object.assign(key, {}));

        expect(frame()).toBeNull();
        expect(document.querySelector("[data-play-screen]")).not.toBeNull();
        expect(key.defaultPrevented).toBe(true);
        expect(screen.emitted("close")).toBeUndefined();

        await vi.advanceTimersByTimeAsync(600);

        expect(screen.emitted("close")).toHaveLength(1);
        window.removeEventListener("keydown", shortcut);
        screen.unmount();
    });

    it("leaves the page underneath inert, silent and without keys while it plays", () => {
        const app = document.body.appendChild(document.createElement("div"));
        app.id = "app";
        const cancel = vi.fn();
        vi.stubGlobal("speechSynthesis", { cancel });
        const shortcut = vi.fn();
        window.addEventListener("keydown", shortcut);
        const { screen } = mounted();

        document.body.dispatchEvent(new KeyboardEvent("keydown", { key: "?", bubbles: true }));

        expect(app.hasAttribute("inert")).toBe(true);
        expect(shortcut).not.toHaveBeenCalled();

        screen.unmount();

        expect(app.hasAttribute("inert")).toBe(false);
        expect(cancel).toHaveBeenCalled();
        window.removeEventListener("keydown", shortcut);
        vi.unstubAllGlobals();
    });

    it("says it did not load when the door never says it opened", async () => {
        const { screen } = mounted();

        await vi.advanceTimersByTimeAsync(8000);

        expect(document.querySelector("[role=alert]")).not.toBeNull();

        hear("open", "http://127.0.0.1:54710", frame().contentWindow);
        await screen.vm.$nextTick();

        expect(document.querySelector("[role=alert]")).toBeNull();
        screen.unmount();
    });
});
