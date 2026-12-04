// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import MenuSkeleton from "@components/menu/MenuSkeleton.vue";

describe("MenuSkeleton", () => {
    it("draws three shimmering item lines unless asked for another count, and says it is loading", () => {
        const three = mount(MenuSkeleton);
        const five = mount(MenuSkeleton, { props: { count: 5 } });

        expect(three.get("[data-menu-skeleton]").attributes("aria-busy")).toBe("true");
        expect(three.findAll(".skeleton-shimmer")).toHaveLength(6);
        expect(five.findAll(".skeleton-shimmer")).toHaveLength(10);
    });
});
