// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import TerminalScreen from "@components/display/TerminalScreen.vue";

describe("TerminalScreen", () => {
    it("shows its lines on the terminal ground and moves to its newest lines when asked", () => {
        const scrollTo = vi.spyOn(HTMLElement.prototype, "scrollTo").mockImplementation(() => undefined);
        const view = mount(TerminalScreen, {
            attrs: { "aria-label": "Log lines" },
            slots: { default: "<pre>build done</pre>" },
        });

        view.vm.showNewestLines();

        expect(view.get("[data-terminal-screen]").classes()).toContain("bg-term");
        expect(view.get('[aria-label="Log lines"]').text()).toBe("build done");
        expect(scrollTo).toHaveBeenCalledOnce();
    });
});
