// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";

const page = reactive({ url: "/artifacts/1/screens/1", props: {} });
const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, usePage: () => page, router: { visit } }));

const { default: Show } = await import("./Show.vue");

function sheet(position: number) {
    const frame = { address: `/artifact-screens/${position}`, title: "Checkout", width: 1280, height: 800 };

    return {
        screen: { title: "Checkout", frame, line: null, tryAgain: null },
        rows: [],
        position,
        total: 3,
        previousHref: position > 1 ? `/artifacts/1/screens/${position - 1}` : null,
        nextHref: position < 3 ? `/artifacts/1/screens/${position + 1}` : null,
    };
}

function mounted(shownSheet: object) {
    return mount(Show, {
        attachTo: document.body,
        props: {
            head: {},
            line: { version: 1 },
            titleExtensions: [],
            sheet: shownSheet,
            system: null,
            systemHead: null,
            play: null,
        } as never,
        global: {
            stubs: {
                ArtifactHeader: { template: "<header><slot /></header>" },
                ArtifactLine: { template: "<div data-line><slot /></div>" },
                ScreenRows: true,
                PageActionButton: { props: ["action"], template: "<button data-try-again>{{ action.label }}</button>" },
            },
        },
    });
}

describe("The page of an artifact", () => {
    afterEach(() => {
        visit.mockClear();
        document.body.innerHTML = "";
    });

    it("opens the next screen with the right arrow", () => {
        const shown = mounted(sheet(1));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight" }));

        expect(visit).toHaveBeenCalledWith("/artifacts/1/screens/2", { preserveState: true });
        shown.unmount();
    });

    it("leaves arrow keys at the edge and with modifiers", () => {
        const shown = mounted(sheet(1));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowLeft" }));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight", shiftKey: true }));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight", ctrlKey: true }));

        expect(visit).not.toHaveBeenCalled();
        shown.unmount();
    });

    it("leaves arrow keys in an input", () => {
        const shown = mounted(sheet(2));
        const input = document.createElement("input");
        document.body.append(input);
        input.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight", bubbles: true }));

        expect(visit).not.toHaveBeenCalled();
        shown.unmount();
    });

    it.each(["menu", "dialog", "alertdialog", "tablist", "listbox"])("leaves arrow keys to a %s", (role) => {
        const shown = mounted(sheet(2));
        const taker = document.createElement("div");
        taker.setAttribute("role", role);
        document.body.append(taker);
        taker.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight", bubbles: true }));

        expect(visit).not.toHaveBeenCalled();
        shown.unmount();
    });

    it("leaves the right arrow on the last screen, and both with Cmd or Alt", () => {
        const shown = mounted(sheet(3));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight" }));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowLeft", metaKey: true }));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowLeft", altKey: true }));

        expect(visit).not.toHaveBeenCalled();
        shown.unmount();
    });

    it("uses the arrow keys while the screen fills the window", async () => {
        const shown = mounted(sheet(2));
        await shown.get("[data-play]").trigger("click");
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowLeft" }));

        expect(visit).toHaveBeenCalledWith("/artifacts/1/screens/1", { preserveState: true });
        expect(shown.find("[data-full-screen-bar]").exists()).toBe(true);
        shown.unmount();
    });

    it("offers Play without a door only where one screen is open, and then fills the window with the still", () => {
        expect(mounted(sheet(1)).find("header [data-play]").exists()).toBe(true);
        expect(
            mounted({ ...sheet(1), screen: null, rows: [{}] })
                .find("[data-play]")
                .exists(),
        ).toBe(false);
    });

    it("offers to try again under the line of a screen that was given up", () => {
        const screen = { title: "Checkout", frame: null, line: "Gave up", tryAgain: { label: "Try again" } };
        const shown = mounted({ ...sheet(1), screen });

        expect(shown.get("[data-try-again]").text()).toBe("Try again");
        expect(mounted(sheet(1)).find("[data-try-again]").exists()).toBe(false);
    });

    it("stays in full screen on another screen, and goes there without the page being made anew", async () => {
        const shown = mounted(sheet(1));
        await shown.get("[data-play]").trigger("click");
        await nextTick();
        const stage = shown.get("[data-screen-stage]").element;

        const next = shown.get("[data-full-screen-bar] a");
        expect(next.attributes("preserve-state")).toBeDefined();

        page.url = "/artifacts/1/screens/2";
        await shown.setProps({ sheet: sheet(2) } as never);

        expect(shown.get("[data-screen-stage]").element).toBe(stage);
        expect(shown.find("[data-full-screen-bar]").exists()).toBe(true);
        expect(shown.get("iframe").attributes("src")).toBe("/artifact-screens/2");
    });
});
