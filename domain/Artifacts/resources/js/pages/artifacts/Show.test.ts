// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive } from "vue";

const page = reactive({ url: "/artifacts/1/screens/1", props: {} });

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, usePage: () => page }));

const { default: Show } = await import("./Show.vue");

function sheet(position: number) {
    const frame = { address: `/artifact-screens/${position}`, title: "Checkout", width: 1280, height: 800 };

    return {
        screen: { title: "Checkout", frame, line: null },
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
        props: { head: {}, line: { version: 1 }, titleExtensions: [], sheet: shownSheet, system: null } as never,
        global: {
            stubs: {
                ArtifactHeader: { template: "<header><slot /></header>" },
                ArtifactLine: { template: "<div data-line><slot /></div>" },
                ScreenRows: true,
            },
        },
    });
}

describe("The page of an artifact", () => {
    afterEach(() => {
        document.body.innerHTML = "";
    });

    it("offers full screen only where one screen is open", () => {
        expect(mounted(sheet(1)).find("header [data-full-screen]").exists()).toBe(true);
        expect(
            mounted({ ...sheet(1), screen: null, rows: [{}] })
                .find("[data-full-screen]")
                .exists(),
        ).toBe(false);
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
});
