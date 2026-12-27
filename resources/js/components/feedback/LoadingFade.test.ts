// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import LoadingFade from "./LoadingFade.vue";

describe("LoadingFade", () => {
    it("says that it loads with a spinner, and shows its content once loaded", async () => {
        const view = mount(LoadingFade, { props: { loading: true }, slots: { default: "<p data-content>Notes</p>" } });

        expect(view.find("[data-loading-spinner]").exists()).toBe(true);
        expect(view.attributes("aria-busy")).toBe("true");

        await view.setProps({ loading: false });

        expect(view.find("[data-loading-spinner]").exists()).toBe(false);
        expect(view.attributes("aria-busy")).toBeUndefined();
        expect(view.find("[data-content]").text()).toBe("Notes");
    });
});
