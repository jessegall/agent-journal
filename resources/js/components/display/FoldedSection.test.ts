// @vitest-environment happy-dom
import FoldedSection from "@components/display/FoldedSection.vue";
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { h } from "vue";

describe("FoldedSection", () => {
    it("shows what is in it only once a person opens it", async () => {
        const section = mount(FoldedSection, {
            props: { title: "Details" },
            slots: { default: () => h("p", { "data-inside": "" }, "python-toolkit") },
        });
        const title = section.get("[data-folded-section]");

        expect(title.attributes("aria-expanded")).toBe("false");
        expect(section.find("[data-inside]").exists()).toBe(false);

        await title.trigger("click");

        expect(title.attributes("aria-expanded")).toBe("true");
        expect(section.get("[data-inside]").text()).toBe("python-toolkit");
    });
});
