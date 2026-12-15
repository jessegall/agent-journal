// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import LoadingFade from "./LoadingFade.vue";

describe("LoadingFade", () => {
    it("fades its content out behind a spinner while it loads, and shows it again once loaded", async () => {
        const view = mount(LoadingFade, { props: { loading: true }, slots: { default: "<p data-content>Notes</p>" } });

        expect(view.find("[data-loading-spinner]").exists()).toBe(true);
        expect(view.find("[data-content]").element.parentElement?.className).toContain("opacity-0");

        await view.setProps({ loading: false });

        expect(view.find("[data-loading-spinner]").exists()).toBe(false);
        expect(view.find("[data-content]").element.parentElement?.className).toContain("opacity-100");
    });
});
