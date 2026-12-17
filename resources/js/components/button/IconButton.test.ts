// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
}));

const { default: IconButton } = await import("@components/button/IconButton.vue");

describe("IconButton", () => {
    it("shows its label as a tooltip, but not on a close icon unless asked", () => {
        const search = mount(IconButton, { props: { icon: "search", label: "Search" } });
        const close = mount(IconButton, { props: { icon: "close", label: "Close Build" } });
        const closeAsked = mount(IconButton, { props: { icon: "close", label: "Close Build", tooltip: true } });

        expect(search.get("button").attributes("aria-describedby")).toBeDefined();
        expect(close.get("button").attributes("aria-describedby")).toBeUndefined();
        expect(close.get("button").attributes("aria-label")).toBe("Close Build");
        expect(closeAsked.get("button").attributes("aria-describedby")).toBeDefined();
    });

    it("shows a spinner in the place of its icon while it is busy, and says so", () => {
        const busy = mount(IconButton, { props: { icon: "enter", label: "Send", size: "lg", busy: true } });

        expect(busy.get("button").attributes("aria-busy")).toBe("true");
        expect(busy.get("button").attributes("aria-describedby")).toBeUndefined();
        expect(busy.find("svg").classes()).toContain("invisible");
        expect(busy.find(".spinner").exists()).toBe(true);
    });
});
