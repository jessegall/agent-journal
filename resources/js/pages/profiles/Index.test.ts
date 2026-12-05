// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@shared/listPageTesting";
import Profiles from "./Index.vue";
import type { ProfileDetail } from "@shared/CoreTypes";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { visit: () => undefined, on: () => () => undefined },
}));

const start = { icon: "agents", title: "Profiles", text: "Choose one to read it." } as const;
const layout = listPageLayout({
    items: [{ key: "agent", label: "Agent", line: "Talks with you", href: "/accounts/profiles/agent", icon: null, mark: null, markLabel: null }],
    start,
});
const detail: ProfileDetail = {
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

describe("the Profiles page", () => {
    it("links each profile to its own address and asks to choose one", () => {
        const view = mount(Profiles, { props: { layout, texts: {}, shown: undefined } });

        expect(view.get("[data-profiles] a").attributes("href")).toBe("/accounts/profiles/agent");
        expect(view.find("[data-reader-start]").exists()).toBe(true);
    });

    it("reads the profile named with the rules it works under", () => {
        const view = mount(Profiles, { props: { layout, texts: {}, shown: detail } });

        expect(view.get("[data-profile-reader]").text()).toContain("Strongest");
        expect(view.get("[data-profile-rules]").text()).toContain("Plain words");
    });

    it("says only that a retired profile is retired", () => {
        const view = mount(Profiles, {
            props: { layout, texts: {}, shown: { ...detail, isRetired: true } },
        });

        expect(view.find("[data-profile-retired]").exists()).toBe(true);
        expect(view.find("[data-profile-rules]").exists()).toBe(false);
    });
});
