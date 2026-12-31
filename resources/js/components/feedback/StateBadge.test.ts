// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import StateBadge from "./StateBadge.vue";

it("shows the state's word", () => {
    const badge = mount(StateBadge, { props: { label: "Blocked", tone: "warn" } });

    expect(badge.text()).toBe("Blocked");
});

it("draws a hollow dot for a state waiting to start", () => {
    const badge = mount(StateBadge, { props: { label: "Testing", tone: "waiting" } });

    expect(badge.find(".border-current").exists()).toBe(true);
});

it("turns a ring in place of the dot for work under way", () => {
    const badge = mount(StateBadge, { props: { label: "Signing in", tone: "busy", spins: true } });

    expect(badge.find(".spinner").exists()).toBe(true);
    expect(badge.find(".animate-pulse").exists()).toBe(false);
});
