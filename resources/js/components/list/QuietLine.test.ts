// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: {} }), Link: { template: "<a><slot /></a>" } }));

const { default: QuietLine } = await import("./QuietLine.vue");

describe("QuietLine", () => {
    it("shows its icon, its words and what stands after them, and can be pressed", async () => {
        const line = mount(QuietLine, { props: { icon: "command", text: "Ran a command" }, slots: { default: "ls" } });

        expect(line.find("svg").exists()).toBe(true);
        expect(line.text()).toContain("Ran a command");
        expect(line.text()).toContain("ls");

        await line.trigger("click");
        expect(line.emitted("click")).toHaveLength(1);
    });

    it("shows no icon when it has none", () => {
        expect(
            mount(QuietLine, { props: { icon: null, text: "Done" } })
                .find("svg")
                .exists(),
        ).toBe(false);
    });
});
