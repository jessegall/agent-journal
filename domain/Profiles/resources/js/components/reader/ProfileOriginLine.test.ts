// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ShippedStateData } from "@generated/types/core";
import type { ProfileOriginData } from "@generated/types/profiles";
import ProfileOriginLine from "./ProfileOriginLine.vue";

const origin: ProfileOriginData = { mark: "changed", label: "Built-in, changed" };
const shipped: ShippedStateData = {
    isNewVersion: false,
    mark: "Changed",
    viewLabel: "View original",
    mineLabel: "Yours",
    originalLabel: "Original",
    staysLabel: "Stays",
    reset: null,
    take: null,
    keep: null,
};

describe("ProfileOriginLine", () => {
    it("opens the original for a changed profile", async () => {
        const view = mount(ProfileOriginLine, { props: { origin, shipped } });

        expect(view.text()).toContain(origin.label);
        await view.get("button").trigger("click");
        expect(view.emitted("view")).toHaveLength(1);
    });

    it("leaves the changed actions out when a new version waits", () => {
        const view = mount(ProfileOriginLine, { props: { origin, shipped: { ...shipped, isNewVersion: true } } });

        expect(view.find("button").exists()).toBe(false);
    });

    it("offers reset for a changed profile", () => {
        const action = { label: "Reset" } as NonNullable<ShippedStateData["reset"]>;
        const view = mount(ProfileOriginLine, {
            props: { origin, shipped: { ...shipped, reset: action } },
            global: {
                stubs: { PageActionButton: { props: ["action"], template: "<button>{{ action.label }}</button>" } },
            },
        });

        expect(view.text()).toContain("Reset");
    });
});
