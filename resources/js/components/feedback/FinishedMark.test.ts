// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import FinishedMark from "@components/feedback/FinishedMark.vue";

describe("FinishedMark", () => {
    it("draws a large tick in the good tone", () => {
        const view = mount(FinishedMark);

        expect(view.get("[data-finished-mark]").classes()).toEqual(expect.arrayContaining(["size-12", "text-tone-good"]));
        expect(view.find("svg, [data-icon]").exists()).toBe(true);
    });
});
