// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";

describe("SkeletonLines", () => {
    it("stands as a status named by its label, a heading bar above the lines", () => {
        const view = mount(SkeletonLines, { props: { label: "Loading the preview" } });
        const status = view.get('[role="status"]');

        expect(status.attributes("aria-label")).toBe("Loading the preview");
        expect(status.findAll("span")).toHaveLength(5);
    });
});
