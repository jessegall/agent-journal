// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SearchField from "@components/form/SearchField.vue";

describe("SearchField", () => {
    it("holds a trailing control at the end of an inset field", () => {
        const view = mount(SearchField, {
            props: { inset: true, label: "Search" },
            slots: { end: '<button data-end type="button">filter</button>' },
        });

        expect(view.find("[data-end]").exists()).toBe(true);
    });
});
