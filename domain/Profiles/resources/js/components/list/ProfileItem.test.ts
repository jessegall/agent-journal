// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { listRow } from "@shared/testing/made";
import type { ProfileListItemData } from "@generated/types/profiles";
import ProfileItem from "./ProfileItem.vue";

const item: ProfileListItemData = {
    ...listRow({ key: "profile", label: "Builder", icon: "id-card", detail: "Opus" }),
    origin: { mark: "built-in", label: "Built-in" },
    tooltip: "Claude · Opus · Medium",
};

describe("ProfileItem", () => {
    it("shows the name, model and origin even without a driver", () => {
        const view = mount(ProfileItem, { props: { item } });

        expect(view.text()).toContain("Builder");
        expect(view.text()).toContain("Opus");
        expect(view.get('[data-icon-corner="built-in"]').attributes("aria-label")).toBe("Built-in");
        expect(view.get('[data-icon-corner="built-in"]').attributes("title")).toBeUndefined();
    });

    it("shows no origin mark for a profile made by a user", () => {
        const view = mount(ProfileItem, { props: { item: { ...item, origin: null } } });

        expect(view.find("[data-icon-corner]").exists()).toBe(false);
    });
});
