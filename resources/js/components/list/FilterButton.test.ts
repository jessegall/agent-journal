// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import FilterButton from "./FilterButton.vue";

function button(chosenText: string | null) {
    return mount(FilterButton, { props: { label: "From", clearLabel: "Remove “Ada”", chosenText } });
}

describe("FilterButton", () => {
    it("says what it filters while nothing is chosen", () => {
        const view = button(null);

        expect(view.get('[data-filter="From"]').text()).toBe("From");
        expect(view.find("[data-filter-clear]").exists()).toBe(false);
    });

    it("says what is chosen, with a cross that clears it", async () => {
        const view = button("Ada");

        expect(view.get('[data-filter="From"]').text()).toBe("Ada");

        await view.get("[data-filter-clear]").trigger("click");

        expect(view.emitted("clear")).toHaveLength(1);
    });
});
