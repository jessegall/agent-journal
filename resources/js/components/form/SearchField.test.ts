// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SearchField from "@components/form/SearchField.vue";

describe("SearchField", () => {
    it("holds a trailing control at the end of an inset field and makes room for it", () => {
        const view = mount(SearchField, {
            props: { inset: true, label: "Search" },
            slots: { end: '<button data-end type="button">filter</button>' },
        });

        expect(view.find("[data-end]").exists()).toBe(true);
        expect(view.get("input").classes()).toContain("pr-[30px]");
    });

    it("leaves the end free when no control is given", () => {
        const view = mount(SearchField, { props: { inset: true, label: "Search" } });

        expect(view.get("input").classes()).not.toContain("pr-[30px]");
    });
});
