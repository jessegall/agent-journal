// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import TitleValue from "./TitleValue.vue";

describe("TitleValue", () => {
    it("shows the value after a dot that a screen reader skips", () => {
        const view = mount(TitleValue, { props: { value: "journal-shell" } });

        expect(view.get("[data-title-value]").text()).toBe("journal-shell");
        expect(view.get('[aria-hidden="true"]').text()).toBe("");
    });
});
