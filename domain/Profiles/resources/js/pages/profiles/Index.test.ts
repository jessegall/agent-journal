// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@layouts/listPage.fixture";
import Profiles from "./Index.vue";
import ProfileReader from "./partials/ProfileReader.vue";
import type { ProfilePageTargetData } from "@generated/types/profiles";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit: () => undefined, on: () => () => undefined },
}));

const start = { icon: "profiles", title: "Profiles", text: "Choose one to read it." } as const;
const layout = listPageLayout({
    items: [{ key: "agent", label: "Agent", line: "Talks with you", href: "/accounts/profiles/agent", icon: null, mark: null, markLabel: null }],
    start,
});
const detail: ProfilePageTargetData = {
    key: "agent",
    label: "Agent",
    description: "Talks with you",
    isRetired: false,
    type: "Agent",
    tier: "Strongest",
    tierDescription: "Hard work.",
    preferredDriver: null,
    rules: { isRead: true, groups: [{ label: "Project rules", rules: [{ number: 7, text: "Plain words" }] }] },
    script: null,
};

describe("the Profiles pages", () => {
    it("links each profile to its own address and asks to choose one", () => {
        const view = mount(Profiles, { props: { layout } });

        expect(view.get("[data-profiles] a").attributes("href")).toBe("/accounts/profiles/agent");
        expect(view.find("[data-reader-start]").exists()).toBe(true);
    });

    it("reads the profile named with the rules it works under", () => {
        const view = mount(ProfileReader, { props: { target: detail, texts: {} } });

        expect(view.get("[data-profile-reader]").text()).toContain("Strongest");
        expect(view.get("[data-profile-rules]").text()).toContain("Plain words");
    });

    it("says only that a retired profile is retired", () => {
        const view = mount(ProfileReader, { props: { target: { ...detail, isRetired: true }, texts: {} } });

        expect(view.find("[data-profile-retired]").exists()).toBe(true);
        expect(view.find("[data-profile-rules]").exists()).toBe(false);
    });
});
