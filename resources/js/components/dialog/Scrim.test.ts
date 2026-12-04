// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Scrim from "@components/dialog/Scrim.vue";

describe("Scrim", () => {
    it("is the full scrim unless asked to be light, and asks to close when clicked", async () => {
        const full = mount(Scrim);
        const light = mount(Scrim, { props: { strength: "light" } });

        await light.get("[data-scrim]").trigger("click");

        expect(full.get("[data-scrim]").classes()).toContain("bg-scrim");
        expect(light.get("[data-scrim]").classes()).toContain("bg-black/5");
        expect(light.emitted("close")).toHaveLength(1);
    });
});
