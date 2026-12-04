// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TopBand from "@components/shell/TopBand.vue";

describe("TopBand", () => {
    it("lays out its mark, its message as a status and its end, on its coloured edge", () => {
        const view = mount(TopBand, {
            props: { edge: "border-t-tone-good" },
            slots: { lead: "<i data-lead />", default: "<strong>Updated</strong>", end: "<button>Hide</button>" },
        });

        expect(view.classes()).toContain("border-t-tone-good");
        expect(view.get('[role="status"]').text()).toBe("Updated");
        expect(view.find("[data-lead]").exists()).toBe(true);
        expect(view.get("button").text()).toBe("Hide");
    });
});
