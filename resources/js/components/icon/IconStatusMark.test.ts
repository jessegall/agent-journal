// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import IconStatusMark from "@components/icon/IconStatusMark.vue";

describe("IconStatusMark", () => {
    it("draws each status on the icon's corner, named by its word", () => {
        const failed = mount(IconStatusMark, { props: { status: "failed", label: "Failed" } });
        const ended = mount(IconStatusMark, { props: { status: "ended", label: "Ended" } });

        expect(failed.get("[data-icon-status]").attributes("aria-label")).toBe("Failed");
        expect(failed.get("[data-icon-status]").classes()).toContain("bg-danger");
        expect(failed.text()).toBe("!");
        expect(ended.get("[data-icon-status] span").classes()).toContain("rounded-full");
    });
});
