// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import StateBadge from "./StateBadge.vue";

it("shows the state's word in its tone", () => {
    const badge = mount(StateBadge, { props: { label: "Blocked", tone: "warn" } });

    expect(badge.text()).toBe("Blocked");
    expect(badge.classes()).toContain("text-tone-warn");
});

it("draws a hollow dot for a state waiting to start", () => {
    const badge = mount(StateBadge, { props: { label: "Testing", tone: "waiting" } });

    expect(badge.find(".border-current").exists()).toBe(true);
});
