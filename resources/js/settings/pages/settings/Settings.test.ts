// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import Settings from "./Settings.vue";

const posts: { url: string; body: Record<string, unknown> }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {
        get: () => undefined,
        post: (url: string, body: Record<string, unknown>) => posts.push({ url, body }),
        on: () => () => undefined,
    },
}));
vi.mock("@library/ConnectedProjects", () => ({ default: { template: "<div data-connected-projects />" } }));

const general = {
    owner: "core",
    revision: 4,
    key: "general",
    label: "General",
    description: "The journal's name",
    isSwitched: false,
    isOn: false,
    isConnections: false,
    isTunnel: false,
    switchKey: null,
    rows: [
        {
            key: "display_name",
            label: "Name",
            description: null,
            text: "Journal",
            isEditable: true,
            editor: "text",
            options: [],
            isChanged: true,
        },
    ],
};
const tasks = { ...general, key: "domain_tasks", label: "Tasks", isSwitched: true, isOn: true, rows: [] };
const tunnel = { address: "", hasGateway: false, isGatewayRunning: false, gatewayKeys: [] };

describe("the Settings page", () => {
    beforeEach(() => (posts.length = 0));

    it("lists the groups, On or Off for a switched one, and reads the first", () => {
        const view = mount(Settings, {
            props: {
                section: "",
                integrationsUrl: null,
                groups: [general, tasks],
                tunnel,
                connections: null,
                isSetupRequired: false,
            },
        });

        expect(view.get("[data-setting-group='domain_tasks']").text()).toContain("On");
        expect(view.find("[data-setting-reader='general']").exists()).toBe(true);
    });

    it("saves a changed setting with its group's owner and revision, and resets a changed group", async () => {
        const view = mount(Settings, {
            props: {
                section: "general",
                integrationsUrl: null,
                groups: [general, tasks],
                tunnel,
                connections: null,
                isSetupRequired: false,
            },
        });
        const input = view.get("[data-setting='display_name'] input");

        (input.element as HTMLInputElement).value = "Desk";
        await input.trigger("change");
        await view.get("[data-setting-reset]").trigger("click");

        expect(posts[0]).toEqual({
            url: "/settings/save",
            body: { owner: "core", group: "general", revision: 4, display_name: "Desk" },
        });
        expect(posts[1].url).toBe("/settings/reset");
    });

    it("shows setup while the settings tables are unavailable", () => {
        const view = mount(Settings, {
            props: {
                section: "",
                integrationsUrl: null,
                groups: [],
                tunnel: null,
                connections: null,
                isSetupRequired: true,
            },
        });

        expect(view.find("[data-settings-setup]").exists()).toBe(true);
        expect(view.find("[data-setting-groups]").exists()).toBe(false);
    });
});
