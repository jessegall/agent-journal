// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h, ref } from "vue";
import PlayScreen from "./PlayScreen.vue";

const DOOR = "http://127.0.0.1:54710/play";

function mounted() {
    const sent: { ticket: string; target: string }[] = [];

    vi.spyOn(HTMLFormElement.prototype, "submit").mockImplementation(function (this: HTMLFormElement) {
        sent.push({ ticket: this.querySelector("input")!.value, target: this.target });
    });

    const props = { door: DOOR, ticket: "abc", screens: ["home", "done"], start: "home" };
    const screen = mount(PlayScreen, { attachTo: document.body, props });

    return { screen, sent };
}

function frame(): HTMLIFrameElement {
    return document.querySelector("[data-play-frame]")!;
}

function hear(data: unknown, origin: string, source: MessageEventSource | null) {
    window.dispatchEvent(new MessageEvent("message", { data, origin, source }));
}

/** Stands in for the window of the frame, which this DOM does not load. */
function standIn() {
    const postMessage = vi.fn();
    const own = { postMessage } as unknown as MessageEventSource;
    Object.defineProperty(frame(), "contentWindow", { value: own });

    return { own, postMessage };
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

    it("follows the screens of the design it knows, with Back and Forward through those seen", async () => {
        const { screen } = mounted();
        const { own, postMessage: sent } = standIn();

        hear("screen:gone", "http://127.0.0.1:54710", own);
        hear("screen:done", "http://elsewhere.test", own);
        hear("screen:done", "http://127.0.0.1:54710", window);
        hear({ screen: "done" }, "http://127.0.0.1:54710", own);

        expect(screen.emitted("screen")).toBeUndefined();

        hear("screen:home", "http://127.0.0.1:54710", own);
        hear("screen:done", "http://127.0.0.1:54710", own);
        await screen.vm.$nextTick();
        document.querySelector<HTMLButtonElement>("[data-play-back]")!.click();
        await screen.vm.$nextTick();

        expect(sent).toHaveBeenCalledWith("screen:home", "http://127.0.0.1:54710");

        document.querySelector<HTMLButtonElement>("[data-play-forward]")!.click();

        expect(screen.emitted("screen")).toBeUndefined();

        document.querySelector<HTMLButtonElement>("[data-play-close]")!.click();

        expect(screen.emitted("screen")).toEqual([["done"]]);
        screen.unmount();
    });

    it("starts at the screen it is given once the design says it is there", () => {
        const props = { door: DOOR, ticket: "abc", screens: ["home", "done"], start: "done" };
        vi.spyOn(HTMLFormElement.prototype, "submit").mockImplementation(() => {});
        const screen = mount(PlayScreen, { attachTo: document.body, props });
        const { own, postMessage: sent } = standIn();

        hear("screen:home", "http://127.0.0.1:54710", own);

        expect(sent.mock.calls).toEqual([["screen:done", "http://127.0.0.1:54710"]]);
        expect(screen.emitted("screen")).toBeUndefined();
        screen.unmount();
    });

    it("gives one screen for a burst of names, as it closes", async () => {
        const { screen } = mounted();
        const own = frame().contentWindow;
        hear("screen:home", "http://127.0.0.1:54710", own);

        for (let name = 0; name < 1000; name++) {
            hear(name % 2 === 0 ? "screen:done" : "screen:home", "http://127.0.0.1:54710", own);
        }

        expect(screen.emitted("screen")).toBeUndefined();

        hear("screen:done", "http://127.0.0.1:54710", own);
        hear("closed", "http://127.0.0.1:54710", own);
        await vi.advanceTimersByTimeAsync(600);

        expect(screen.emitted("screen")).toEqual([["done"]]);
        screen.unmount();
    });

    it("names a linked artifact only just after a press, not often, and only in its one shape", () => {
        const { screen } = mounted();
        const { own } = standIn();
        const linked = "artifact:01arz3ndektsv4rrffq69g5fav/home";
        vi.spyOn(performance, "now").mockReturnValue(10_000);
        vi.stubGlobal("navigator", { userActivation: { isActive: false } });
        hear(linked, "http://127.0.0.1:54710", own);

        expect(screen.emitted("follow")).toBeUndefined();

        vi.stubGlobal("navigator", { userActivation: { isActive: true } });
        hear("artifact:../x", "http://127.0.0.1:54710", own);
        hear(linked, "http://elsewhere.test", own);
        hear(linked, "http://127.0.0.1:54710", window);
        hear(linked, "http://127.0.0.1:54710", own);
        hear(linked, "http://127.0.0.1:54710", own);

        expect(screen.emitted("follow")).toEqual([["01arz3ndektsv4rrffq69g5fav/home", "home"]]);
        screen.unmount();
        vi.unstubAllGlobals();
    });

    it("gives the page back after one play followed another", async () => {
        const app = document.body.appendChild(document.createElement("div"));
        app.id = "app";
        vi.spyOn(HTMLFormElement.prototype, "submit").mockImplementation(() => {});
        const ticket = ref<string | null>("one");
        const props = { door: DOOR, screens: ["home"], start: "home" };
        const Host = defineComponent(
            () => () => (ticket.value ? h(PlayScreen, { ...props, key: ticket.value, ticket: ticket.value }) : null),
        );
        const host = mount(Host, { attachTo: document.body });

        ticket.value = "two";
        await host.vm.$nextTick();
        ticket.value = null;
        await host.vm.$nextTick();

        expect(app.hasAttribute("inert")).toBe(false);
        host.unmount();
    });

    it("says it is closing as soon as the design says it closed", () => {
        const { screen } = mounted();

        hear("closed", "http://127.0.0.1:54710", frame().contentWindow);

        expect(screen.emitted("closing")).toHaveLength(1);
        expect(screen.emitted("close")).toBeUndefined();
        screen.unmount();
    });
});
