// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TileViewSwitch from "@components/list/TileViewSwitch.vue";

describe("TileViewSwitch", () => {
    it("switches between the grid and the list", async () => {
        const view = mount(TileViewSwitch, { props: { modelValue: "grid" } });
        const radios = view.findAll('[role="radio"]');

        expect(radios.map((radio) => radio.attributes("aria-checked"))).toEqual(["true", "false"]);

        await radios[1].trigger("click");

        expect(view.emitted("update:modelValue")?.at(-1)).toEqual(["list"]);
    });
});
