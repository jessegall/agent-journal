// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ScrollPage from "@components/reader/ScrollPage.vue";

describe("ScrollPage", () => {
    it("renders the content in the Inertia scroll region", () => {
        const view = mount(ScrollPage, { slots: { default: "Process output" } });

        expect(view.get("[scroll-region]").text()).toBe("Process output");
        expect(view.get("[scroll-region]").classes()).toContain("overflow-y-auto");
    });
});
