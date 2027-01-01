// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ Link: { template: "<a><slot /></a>" }, router: { post } }));

const { default: SystemRules } = await import("./SystemRules.vue");

const rules = { html: "<p>Every rule</p>", outline: [] };

const standing = {
    state: "Version 2 waits",
    notice: "You use version 1",
    action: { label: "Use version 2", href: "/use", version: 2, note: null },
    asks: true,
    changes: {
        title: "Changes in version 2",
        summary: "1 line",
        count: 1,
        colours: [],
        components: [],
        lines: [{ text: "A new rule", type: "item", change: "added" }],
    },
};

function mounted() {
    return mount(SystemRules, {
        props: { rules, standing },
        global: { stubs: { RichText: { template: "<div data-whole />" } } },
    });
}

describe("The rules of a design system", () => {
    it("opens on what changed and shows all of them on a press", async () => {
        const shown = mounted();

        expect(shown.find("[data-system-changes]").exists()).toBe(true);

        await shown.get('[data-system-view="all"]').trigger("click");

        expect(shown.find("[data-system-changes]").exists()).toBe(false);
        expect(shown.find("[data-whole]").exists()).toBe(true);
    });

    it("sends the version with the press", async () => {
        await mounted().get("[data-system-take]").trigger("click");

        expect(post).toHaveBeenCalledWith("/use", { version: 2 }, expect.objectContaining({ preserveState: true }));
    });
});
