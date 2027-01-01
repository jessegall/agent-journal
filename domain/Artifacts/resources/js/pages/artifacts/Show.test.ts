// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";

const page = reactive({ url: "/artifacts/1/screens/1", props: {} });
const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => page,
    router: { visit },
    useForm: () => ({ post: vi.fn() }),
}));

const { default: Show } = await import("./Show.vue");

function sheet(position: number) {
    const frame = { address: `/artifact-screens/${position}`, title: "Checkout", width: 1280, height: 800 };

    return {
        screen: { title: "Checkout", frame, line: null, tryAgain: null, inProgress: null },
        rows: [],
        position,
        total: 3,
        allScreensHref: `/artifacts/1?view=screens&screen=${position}`,
        previousHref: position > 1 ? `/artifacts/1/screens/${position - 1}` : null,
        nextHref: position < 3 ? `/artifacts/1/screens/${position + 1}` : null,
    };
}

const play = {
    askHref: "/artifacts/1/play",
    doorAddress: "http://127.0.0.1:54710/play",
    screens: [],
    followHref: "/artifacts/1/play/follow",
};

function mounted(shownSheet: object, offered: object | null = null, blocked: string | null = null) {
    return mount(Show, {
        attachTo: document.body,
        props: {
            head: {},
            line: { version: 1 },
            titleExtensions: [],
            sheet: shownSheet,
            system: null,
            systemHead: null,
            play: offered,
            playBlocked: blocked,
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

    it("says in the place of Play why there is none, beside full screen", () => {
        const shown = mounted(sheet(1), null, "Requires Chrome or Edge");

        expect(shown.find("[data-play-blocked]").text()).toBe("Requires Chrome or Edge");
        expect(shown.find("[data-full-screen]").exists()).toBe(true);
        shown.unmount();
    });

    it("opens the next screen with the right arrow", () => {
        const shown = mounted(sheet(1));
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight" }));

        expect(visit).toHaveBeenCalledWith("/artifacts/1/screens/2", { preserveState: true });
        shown.unmount();
    });

    it("offers all screens beside the pager, and none where there is one screen", () => {
        const several = mounted(sheet(2));
        const one = mounted({ ...sheet(1), total: 1, allScreensHref: null });

        expect(several.find("[data-all-screens]").exists()).toBe(true);
        expect(one.find("[data-all-screens]").exists()).toBe(false);
        several.unmount();
        one.unmount();
    });

    it("goes back from all screens to the open one with Escape, and opens no other with the arrows", () => {
        const shown = mounted({ ...sheet(2), screen: null, rows: [{}] });

        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight" }));

        expect(visit).not.toHaveBeenCalled();

        window.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape" }));

        expect(visit).toHaveBeenCalledWith("/artifacts/1?view=screens&screen=2", { preserveState: true });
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
        await shown.get("[data-full-screen]").trigger("click");
        window.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowLeft" }));

        expect(visit).toHaveBeenCalledWith("/artifacts/1/screens/1", { preserveState: true });
        expect(shown.find("[data-full-screen-bar]").exists()).toBe(true);
        shown.unmount();
    });

    it("offers full screen, and no Play anywhere, for a design with nothing to play", () => {
        const shown = mounted(sheet(1));

        expect(shown.find("header [data-full-screen]").exists()).toBe(true);
        expect(shown.find("[data-play]").exists()).toBe(false);
        expect(shown.find("[data-play-over]").exists()).toBe(false);
        expect(
            mounted({ ...sheet(1), screen: null, rows: [{}] })
                .find("[data-full-screen]")
                .exists(),
        ).toBe(false);
    });

    it("offers Play in the header and over the screen, which takes nothing before that", () => {
        const shown = mounted(sheet(1), play);

        expect(shown.find("header [data-play]").exists()).toBe(true);
        expect(shown.find("[data-play-over]").exists()).toBe(true);
        expect(shown.find("[data-full-screen]").exists()).toBe(false);
        expect(shown.get("iframe").attributes("tabindex")).toBe("-1");
        expect(shown.find("[data-screen-stage] .pointer-events-none [data-screen-frame]").exists()).toBe(true);
    });

    it("leaves a screen without a height to be scrolled in its frame", () => {
        const long = sheet(1);
        const frame = { ...long.screen.frame, height: null };
        const shown = mounted({ ...long, screen: { ...long.screen, frame } }, play);

        expect(shown.get("iframe").attributes("tabindex")).toBeUndefined();
        expect(shown.find(".pointer-events-none [data-screen-frame]").exists()).toBe(false);
    });

    it("offers to try again under the line of a screen that was given up", () => {
        const screen = { title: "Checkout", frame: null, line: "Gave up", tryAgain: { label: "Try again" } };
        const shown = mounted({ ...sheet(1), screen });

        expect(shown.get("[data-try-again]").text()).toBe("Try again");
        expect(mounted(sheet(1)).find("[data-try-again]").exists()).toBe(false);
    });

    it("stays in full screen on another screen, and goes there without the page being made anew", async () => {
        const shown = mounted(sheet(1));
        await shown.get("[data-full-screen]").trigger("click");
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

    it("keeps the screens Play goes to with the version that is shown", async () => {
        const shown = mounted(sheet(1), { ...play, screens: [{ name: "old", href: "/old" }] });

        await shown.setProps({ line: { version: 2 }, play: { ...play, screens: [] } } as never);

        expect(shown.findComponent({ name: "PlayButton" }).props("play").screens).toHaveLength(1);
        shown.unmount();
    });
});
