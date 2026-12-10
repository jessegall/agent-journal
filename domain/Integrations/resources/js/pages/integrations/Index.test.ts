// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@layouts/listPage.fixture";

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    Deferred: { template: "<div><slot name='fallback' /></div>" },
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { installation: { isHosted: false } } }),
}));

const { default: Index } = await import("./Index.vue");

const githubRow = { key: "github", label: "GitHub", line: "Not connected", href: "/integrations/github", icon: "connections" as const, mark: null, markLabel: null };

describe("the Integrations page", () => {
    it("lists GitHub and opens its reader once it is chosen", () => {
        const listed = mount(Index, { props: { ...listPageLayout({ items: [githubRow] }), github: null, repositories: undefined } });
        expect(listed.get("[data-list-page-row]").text()).toContain("Not connected");
        expect(listed.find("[data-github-integration]").exists()).toBe(false);

        const chosen = mount(Index, {
            props: { ...listPageLayout({ items: [githubRow], selectedKey: "github" }), github: null, repositories: undefined },
        });
        expect(chosen.find("[data-github-integration] [data-account-connect-choices]").exists()).toBe(true);
    });
});
