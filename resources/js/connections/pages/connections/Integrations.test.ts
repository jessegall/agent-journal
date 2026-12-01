// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Integrations from "./Integrations.vue";
import type { IntegrationCatalogueData } from "@library/CoreTypes";
import type { IntegrationServiceData } from "@generated/types/connections";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, delete: () => undefined, post: () => undefined, on: () => () => undefined },
}));
const installation = vi.hoisted(() => ({ canRunOnMachine: false }));
const appContext = vi.hoisted(() => ({ useAppContext: () => ({ installation }) }));
vi.mock("@library/appContext", () => appContext);
vi.mock("@/framework/appContext", () => appContext);

const github: IntegrationServiceData = {
    key: "github",
    label: "GitHub",
    defaultBase: "https://github.com",
    supportsSelfHosting: true,
    permissions: {},
    capabilities: [],
    abilities: ["Read your repositories"],
    isRegistrationReady: true,
    isCallbackReady: false,
    actions: ["connect"],
};

function catalogueWith(rows: IntegrationCatalogueData["accounts"]["rows"]): IntegrationCatalogueData {
    return { services: [github], accounts: { rows, nextCursor: null }, attempts: [] };
}

describe("the Integrations page", () => {
    it("reads the first service and asks for a tunnel while none is set up", () => {
        const view = mount(Integrations, {
            props: { service: "", tunnelSettingsUrl: "/settings?section=tunnel", catalogue: catalogueWith([]) },
        });

        expect(view.get("[data-integration-reader]").text()).toContain("Not connected");
        expect(view.find("[data-no-tunnel]").exists()).toBe(true);
        expect(view.find("[data-integration-cli]").exists()).toBe(false);
    });

    it("offers the GitHub CLI beside the tunnel while a machine host serves", () => {
        installation.canRunOnMachine = true;
        const view = mount(Integrations, {
            props: { service: "github", tunnelSettingsUrl: "/settings?section=tunnel", catalogue: catalogueWith([]) },
        });
        installation.canRunOnMachine = false;

        expect(view.find("[data-integration-cli-connect]").exists()).toBe(true);
        expect(view.find("[data-no-tunnel]").exists()).toBe(true);
    });

    it("shows the connected account with its status and no Connect", () => {
        const account = {
            id: "acc-1",
            provider: "github",
            instance: "https://github.com",
            label: "octo",
            status: "active" as const,
            generation: 2,
            reason: "",
            isCleanupPending: false,
            actions: ["disconnect" as const],
            isFromGithubCli: false,
        };
        const view = mount(Integrations, {
            props: {
                service: "github",
                tunnelSettingsUrl: "/settings?section=tunnel",
                catalogue: catalogueWith([account]),
            },
        });

        expect(view.get("[data-integration-account='acc-1']").text()).toContain("Connected");
        expect(view.find("[data-no-tunnel]").exists()).toBe(false);
        expect(view.get("[data-integrations]").text()).toContain("Connected as octo");
    });
});
