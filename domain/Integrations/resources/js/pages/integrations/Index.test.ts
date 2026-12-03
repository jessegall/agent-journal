// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Index from "./Index.vue";

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    Deferred: { template: "<div><slot name='fallback' /></div>" },
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

describe("the Integrations page", () => {
    it("offers a token field to connect GitHub while it is not connected", () => {
        const view = mount(Index, { props: { github: undefined, repositories: undefined } });

        expect(view.find("[data-secret-token-form] input[type='password']").exists()).toBe(true);
        expect(view.find("[data-github-connected]").exists()).toBe(false);
    });

    it("names the connected login and offers to disconnect", () => {
        const view = mount(Index, { props: { github: { login: "octo-owner", source: "Pasted token" }, repositories: undefined } });

        expect(view.get("[data-github-connected]").text()).toContain("octo-owner");
        expect(view.find("[data-github-disconnect]").exists()).toBe(true);
        expect(view.find("[data-secret-token-form]").exists()).toBe(false);
    });
});
