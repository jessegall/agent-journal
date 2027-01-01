// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import ScreenFrame from "./ScreenFrame.vue";

const ADDRESS = "/artifact-screens/01screen";

function mounted(height: number | null = 800, fills = false) {
    const frame = { address: ADDRESS, title: "Checkout", width: 1280, height };

    return mount(ScreenFrame, { props: { frame, fills }, attachTo: document.body });
}

function iframe(screen: ReturnType<typeof mounted>): HTMLIFrameElement {
    return screen.get("iframe").element;
}

function showPage(persisted: boolean): void {
    window.dispatchEvent(Object.assign(new Event("pageshow"), { persisted }));
}

describe("ScreenFrame", () => {
    afterEach(() => {
        vi.restoreAllMocks();
        document.body.innerHTML = "";
    });

    it("shows a spinner until the screen is drawn", async () => {
        const screen = mounted();

        expect(screen.find("[data-screen-loading]").exists()).toBe(true);

        await screen.get("iframe").trigger("load");

        expect(screen.find("[data-screen-loading]").exists()).toBe(false);
        expect(screen.emitted("load")).toHaveLength(1);
    });

    it("shows the screen in a frame that may do nothing and names no address of the page", () => {
        const frame = iframe(mounted());

        expect(frame.tagName).toBe("IFRAME");
        expect(frame.getAttribute("sandbox")).toBe("");
        expect(frame.getAttribute("referrerpolicy")).toBe("no-referrer");
        expect(frame.getAttribute("src")).toBe(ADDRESS);
        expect(frame.getAttribute("width")).toBe("1280");
        expect(frame.getAttribute("height")).toBe("800");
        expect(frame.hasAttribute("allow")).toBe(false);
    });

    it("takes the height that is left for a screen without one", () => {
        const frame = iframe(mounted(null));

        expect(frame.hasAttribute("height")).toBe(false);
        expect(frame.classList.contains("h-full")).toBe(true);
    });

    it("fills the whole room it is given, a design and a report alike", () => {
        const design = iframe(mounted(800, true));
        const report = iframe(mounted(null, true));

        expect([...design.classList]).toEqual(expect.arrayContaining(["h-full", "w-full"]));
        expect(design.hasAttribute("height")).toBe(false);
        expect(design.getAttribute("style")).toBeNull();
        expect(design.getAttribute("sandbox")).toBe("");
        expect(design.hasAttribute("allowfullscreen")).toBe(false);
        expect([...report.classList]).toEqual(expect.arrayContaining(["h-full", "w-full"]));
    });

    it("puts a new frame in place at a new address when the browser shows the page again", async () => {
        const screen = mounted();
        const first = iframe(screen);

        showPage(false);
        await screen.vm.$nextTick();

        expect(iframe(screen)).toBe(first);

        showPage(true);
        await screen.vm.$nextTick();

        expect(iframe(screen)).not.toBe(first);
        expect(iframe(screen).getAttribute("src")).toMatch(new RegExp(`^${ADDRESS}\\?visit=\\d+$`));
    });

    it("puts the frame at a new address after Back and Forward", async () => {
        vi.spyOn(performance, "getEntriesByType").mockReturnValue([
            { type: "back_forward" } as PerformanceEntry & { type: string },
        ]);
        const screen = mounted();
        await screen.vm.$nextTick();
        const reached = iframe(screen).getAttribute("src");

        window.dispatchEvent(new Event("popstate"));
        await screen.vm.$nextTick();

        expect(reached).not.toBe(ADDRESS);
        expect(iframe(screen).getAttribute("src")).not.toBe(reached);
    });

    it("asks anew when the screen was made again", async () => {
        const screen = mounted();
        const first = iframe(screen);

        await screen.setProps({
            frame: { address: `${ADDRESS}?made=abc&writer=2`, title: "Checkout", width: 1280, height: 800 },
        });

        expect(iframe(screen)).not.toBe(first);
        expect(iframe(screen).getAttribute("src")).toBe(`${ADDRESS}?made=abc&writer=2`);
    });

    it("takes no pointer or focus when contained, and shapes a screen without a height", () => {
        const screen = mount(ScreenFrame, {
            props: { frame: { address: ADDRESS, title: "Checkout", width: 1200, height: null }, isContained: true },
        });
        const frame = iframe(screen);

        expect(frame.getAttribute("height")).toBe("900");
        expect(frame.getAttribute("tabindex")).toBe("-1");
        expect(frame.getAttribute("sandbox")).toBe("");
        expect(screen.classes()).toContain("pointer-events-none");
    });

    it("waits over a screen that is being drawn, with its word only when it is not contained", async () => {
        const frame = { address: ADDRESS, title: "Checkout", width: 1280, height: 800, waitingLine: "Preparing…" };
        const open = mount(ScreenFrame, { props: { frame } });
        const small = mount(ScreenFrame, { props: { frame, isContained: true } });

        await open.get("iframe").trigger("load");

        expect(open.get("[data-screen-loading]").text()).toBe("Preparing…");
        expect(iframe(open).classList.contains("opacity-0")).toBe(true);
        expect(small.get("[data-screen-loading]").text()).toBe("");

        await open.setProps({ frame: { ...frame, address: `${ADDRESS}?made=abc`, waitingLine: null } });
        await open.get("iframe").trigger("load");

        expect(open.find("[data-screen-loading]").exists()).toBe(false);
    });

    it("is not changed by a message", async () => {
        const screen = mounted();
        const before = screen.html();
        const first = iframe(screen);

        window.dispatchEvent(new MessageEvent("message", { data: { height: 1, src: "https://elsewhere.test" } }));
        await screen.vm.$nextTick();

        expect(iframe(screen)).toBe(first);
        expect(screen.html()).toBe(before);
    });
});
