// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Profiles from "./Profiles.vue";
import type { ProfileDetail } from "@library/CoreTypes";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit: () => undefined, on: () => () => undefined },
}));

const rows = [{ key: "agent", label: "Agent", description: "Talks with you" }];
const detail: ProfileDetail = {
    key: "agent",
    label: "Agent",
    description: "Talks with you",
    isRetired: false,
    type: "Agent",
    tier: "Strongest",
    tierDescription: "Hard work.",
    preferredDriver: null,
    instances: "reusable",
    rules: { isRead: true, groups: [{ label: "Project rules", rules: [{ number: 7, text: "Plain words" }] }] },
    script: null,
};

describe("the Profiles page", () => {
    it("links each profile to its own address and asks to choose one", () => {
        const view = mount(Profiles, { props: { profiles: rows, shown: null } });

        expect(view.get("[data-profiles] a").attributes("href")).toBe("/accounts/profiles/agent");
        expect(view.text()).toContain("Choose a profile to read it.");
    });

    it("reads the profile named with the rules it works under", () => {
        const view = mount(Profiles, { props: { profiles: rows, shown: detail } });

        expect(view.get("[data-profile-reader]").text()).toContain("Strongest");
        expect(view.get("[data-profile-rules]").text()).toContain("Plain words");
    });

    it("says only that a retired profile is retired", () => {
        const view = mount(Profiles, {
            props: { profiles: rows, shown: { ...detail, isRetired: true } },
        });

        expect(view.find("[data-profile-retired]").exists()).toBe(true);
        expect(view.find("[data-profile-rules]").exists()).toBe(false);
    });
});
