// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import Scrim from "@components/dialog/Scrim.vue";

describe("Scrim", () => {
    it("asks to close when clicked", async () => {
        const view = mount(Scrim);

        await view.get("[data-scrim]").trigger("click");

        expect(view.emitted("close")).toHaveLength(1);
    });
});
