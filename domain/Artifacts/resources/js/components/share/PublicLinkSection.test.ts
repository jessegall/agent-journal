// @vitest-environment happy-dom
import { enableAutoUnmount, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shallowRef } from "vue";

const visit = vi.fn();
const close = vi.fn();
const reload = vi.fn();
const page = { url: "/documents", props: {} as Record<string, unknown> };

vi.mock("@inertiajs/vue3", () => ({ router: { visit }, usePage: () => page }));
vi.mock("@shared/useDialog", () => ({
    useDialog: () => ({ opened: shallowRef({ reference: { recordId: "artifact:7" } }), close, reload }),
}));

const { default: PublicLinkSection } = await import("./PublicLinkSection.vue");

enableAutoUnmount(afterEach);

function content(values: Record<string, unknown> = {}) {
    return { address: "https://journal.example", tunnels: [], restriction: null, setUpHref: null, newest: 3, ...values };
}

function mounted(values: Record<string, unknown> = {}) {
    return mount(PublicLinkSection, { props: { content: content(values) } as never });
}

describe("The part of Share about anyone with the link", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        page.url = "/documents";
        page.props = {};
    });

    it("leads to the review of the version on screen, or else of the newest when it opened", async () => {
        page.url = "/artifacts/7/versions/2";
        page.props = { line: { version: 2 } };
        await mounted().find("[data-share-create]").trigger("click");

        page.url = "/artifacts";
        page.props = {};
        const fromList = mounted();
        await fromList.setProps({ content: content({ newest: 4 }) } as never);
        await fromList.find("[data-share-create]").trigger("click");

        expect(visit.mock.calls.map(([address]) => address)).toEqual([
            "/artifacts/7/versions/2/share",
            "/artifacts/7/versions/3/share",
        ]);
    });

    it("goes on to the review once an address opens", async () => {
        const section = mounted({ address: null });

        await section.setProps({ content: content() } as never);

        expect(close).toHaveBeenCalled();
        expect(visit).toHaveBeenCalledWith("/artifacts/7/versions/3/share");
    });

    it("says what a tunnel service can read before one is set up", () => {
        const section = mounted({ address: null, setUpHref: "/settings/tunnels" });

        expect(section.find("[data-share-provider]").exists()).toBe(true);
        expect(mounted().find("[data-share-provider]").exists()).toBe(false);
    });

    it("asks for a version first", () => {
        const section = mounted({ newest: 0 });

        expect(section.find("[data-share-create]").exists()).toBe(false);
        expect(section.find("[data-share-publish-first]").exists()).toBe(true);
    });

    it("reads itself again on return and on reconnect, until it is gone", () => {
        const section = mounted();

        window.dispatchEvent(new Event("focus"));
        window.dispatchEvent(new Event("online"));
        section.unmount();
        window.dispatchEvent(new Event("focus"));

        expect(reload.mock.calls.length).toBe(2);
        expect(reload).toHaveBeenCalledWith({ only: ["section"] });
    });
});
