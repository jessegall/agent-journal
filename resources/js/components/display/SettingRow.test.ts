// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { defineComponent, h } from "vue";
import SettingRow from "@components/display/SettingRow.vue";

describe("SettingRow", () => {
    it("names each control with the title ID of its own row", () => {
        const control = ({ titleId }: { titleId: string }) => h("button", { "aria-labelledby": titleId });
        const rows = defineComponent(() => () => h("div", [
            h(SettingRow, { title: "Model", compact: true }, { default: control }),
            h(SettingRow, { title: "Effort", compact: true }, { default: control }),
        ]));
        const view = mount(rows);

        const labels = view.findAll("button").map((button) => button.attributes("aria-labelledby"));
        expect(new Set(labels).size).toBe(2);
        expect(view.get(`[id="${labels[0]}"]`).text()).toBe("Model");
        expect(view.get(`[id="${labels[1]}"]`).text()).toBe("Effort");
    });
});
