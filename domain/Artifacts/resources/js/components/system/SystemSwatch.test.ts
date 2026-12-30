// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import SystemSwatch from "./SystemSwatch.vue";

describe("A colour of a design system", () => {
    it("copies its value on a press", async () => {
        const writeText = vi.fn().mockResolvedValue(undefined);
        vi.stubGlobal("navigator", { clipboard: { writeText } });
        const colour = { name: "brand", look: "fill", usage: null, values: ["#2f6cc9"] };
        const shown = mount(SystemSwatch, { props: { colour, value: "#2f6cc9", ground: "#ffffff" } });

        await shown.get("[data-system-swatch]").trigger("click");
        await flushPromises();

        expect(writeText).toHaveBeenCalledWith("#2f6cc9");
        expect(shown.text()).toContain("Copied");
        vi.unstubAllGlobals();
    });
});
