// @vitest-environment happy-dom
import DisclosureItem from "@components/list/DisclosureItem.vue";
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { h } from "vue";

describe("DisclosureItem", () => {
    it("opens and shuts its detail from its row", async () => {
        const item = mount(DisclosureItem, {
            slots: { title: () => "Bash", detail: () => h("p", "The input") },
        });
        const row = item.get("button");

        expect(row.attributes("aria-expanded")).toBe("false");
        expect(item.find("[data-disclosure-detail]").exists()).toBe(false);

        await row.trigger("click");

        expect(row.attributes("aria-expanded")).toBe("true");
        expect(item.get("[data-disclosure-detail]").text()).toBe("The input");

        await row.trigger("click");

        expect(item.find("[data-disclosure-detail]").exists()).toBe(false);
    });

    it("starts open when open by default, and follows when that changes", async () => {
        const item = mount(DisclosureItem, {
            props: { isOpenByDefault: true },
            slots: { title: () => "Bash", detail: () => h("p", "The input") },
        });

        expect(item.get("[data-disclosure-detail]").text()).toBe("The input");

        await item.setProps({ isOpenByDefault: false });

        expect(item.find("[data-disclosure-detail]").exists()).toBe(false);
    });

    it("shows a static row without a disclosure button when there is no detail", () => {
        const item = mount(DisclosureItem, {
            props: { variant: "custom", canOpen: false },
            slots: { row: () => "No details" },
        });

        expect(item.text()).toContain("No details");
        expect(item.find("button").exists()).toBe(false);
        expect(item.find("[aria-expanded]").exists()).toBe(false);
    });
});
