// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";

describe("SkeletonLines", () => {
    it("announces one busy region and keeps the individual bars decorative", () => {
        const view = mount(SkeletonLines, { props: { count: 8, height: "tall" } });

        expect(view.findAll('[aria-busy="true"]')).toHaveLength(1);
        expect(view.findAll('.h-6[aria-hidden="true"]')).toHaveLength(8);
        expect(view.get('.h-6').classes()).toContain("motion-reduce:animate-none");
    });
});
