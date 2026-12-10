// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { service as serviceRoute, serviceGroup } from "@generated/routes/settings";
import { beforeEach, describe, expect, it, vi } from "vitest";
import Settings from "./Index.vue";
import { listPageLayout } from "@layouts/listPage.fixture";
import type { SettingsGroupView } from "@shared/CoreTypes";
import type { ServiceGroup, ServicesPageData, ServiceSummaryData } from "@generated/types/settings";

const posts: { url: string; body: Record<string, unknown> }[] = [];
const reloads: { only?: string[] }[] = [];
const visits: { url: string; options: { only?: string[] } }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    usePage: () => ({ url: "/settings", props: {} }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {
        get: () => undefined,
        replace: () => undefined,
        visit: (url: string, options: { only?: string[] }) => visits.push({ url, options }),
        reload: (options: { only?: string[] }) => reloads.push(options),
        post: (url: string, body: Record<string, unknown>) => posts.push({ url, body }),
        on: () => () => undefined,
    },
}));

const queue = {
    name: "queue",
    isRunning: false,
    state: "exited",
    detail: "Exited (255)",
    role: "Job worker",
    health: "",
    startedAt: "2026-12-03T10:00:00Z",
    restarts: 4,
};


const general: SettingsGroupView = {
    owner: "core",
    revision: 4,
    key: "general",
    label: "General",
    description: "The journal's name",
    isSwitched: false,
    isOn: false,
    items: [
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
const tasks = { ...general, key: "domain_tasks", label: "Tasks", isSwitched: true, isOn: true, items: [] };

type MountedProps = {
    section: string;
    groups: SettingsGroupView[];
    isSetupRequired: boolean;
    serviceSummary?: ServiceSummaryData | null;
    serviceItems?: ServicesPageData | null;
    serviceGroup?: ServiceGroup;
};

function mountSettings(input: { props: MountedProps }) {
    const { groups, isSetupRequired, section } = input.props;
    const items = groups.map(group => ({
        key: group.key,
        label: group.label,
        line: group.isSwitched ? null : "Journal",
        href: null,
        icon: null,
        mark: null,
        markLabel: group.isSwitched && !group.isOn ? "Off" : null,
        groupLabel: group.isSwitched ? "Domains" : "This journal",
    }));
    if (!isSetupRequired) {
        items.push({ key: "services", label: "Services", line: "Engine services and agent containers", href: null,
            icon: null, mark: null, markLabel: null, groupLabel: "Diagnostics" });
    }

    const form = (name: string, label: string) => ({
        name, title: label, url: `/settings/${name}`, fields: [], sendLabel: label,
        confirmation: "", draftNoun: null, guidedWay: "", allowsGlobal: false,
    });

    return mount(Settings, {
        props: {
            serviceSummary: null,
            serviceItems: null,
            serviceGroup: "engine",
            requestLog: null,
            openedRequest: null,
            requestLogFilters: null,
            ...input.props,
            service: "",
            unavailableLabel: "Not shown",
            saveForm: form("save", "Save setting"),
            switchForm: form("switch", "Switch group"),
            resetForm: form("reset", "Reset to defaults"),
            serviceLabels: { updating: "Updating", missing: "Not reporting", down: "down", running: "All running",
                engine: "engine services", agents: "agent containers" },
            layout: listPageLayout({
                title: "Settings",
                items: items,
                selectedKey: section || groups[0]?.key || null,
                empty: { title: "Settings are being set up", text: "", icon: "settings" },
            }),
        },
    });
}

describe("the Settings page", () => {
    beforeEach(() => {
        posts.length = 0;
        reloads.length = 0;
        visits.length = 0;
    });

    it("lists the groups, Off only on a switched-off one, and reads the first", () => {
        const switchedOff = { ...tasks, key: "domain_plans", label: "Plans", isOn: false };
        const view = mountSettings({
            props: {
                section: "",
                groups: [general, tasks, switchedOff],
                isSetupRequired: false,
            },
        });

        expect(view.get("[data-setting-group='domain_tasks']").text()).not.toContain("On");
        expect(view.get("[data-setting-group='domain_plans']").text()).toContain("Off");
        expect(view.find("[data-setting-reader='general']").exists()).toBe(true);
    });

    it("groups this journal's settings apart from the domains and names the journal under General", () => {
        const view = mountSettings({
            props: { section: "", groups: [general, tasks], isSetupRequired: false },
        });

        const lists = view.findAll("[data-list-page-items]");
        expect(view.text()).toContain("This journal");
        expect(view.text()).toContain("Domains");
        expect(lists[0]?.text()).toContain("General");
        expect(lists[1]?.text()).toContain("Tasks");
        expect(view.get("[data-setting-group='general']").text()).toContain("Journal");
        expect(view.get("[data-setting-group='domain_tasks']").text()).not.toContain("The journal's name");
    });

    it("saves a changed setting with its group's owner and revision, and resets a changed group", async () => {
        const view = mountSettings({
            props: {
                section: "general",
                groups: [general, tasks],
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

    it("draws a choice with each option's label", () => {
        const interval = {
            key: "interval_hours",
            label: "How often",
            description: null,
            text: "4",
            isEditable: true,
            editor: "choice",
            options: [
                { value: "4", label: "Every 4 hours" },
                { value: "12", label: "Twice a day" },
            ],
            isChanged: false,
        };
        const reporter = { ...general, key: "reporter", label: "Update reports", items: [interval] };
        const view = mountSettings({
            props: { section: "reporter", groups: [general, reporter], isSetupRequired: false },
        });

        expect(view.get("[data-setting='interval_hours']").text()).toContain("Every 4 hours");
    });

    it("marks a stopped service and opens only the log the owner chooses", async () => {
        const serviceSummary: ServiceSummaryData = {
            engine: { isAvailable: true, count: 1 },
            agents: { isAvailable: true, count: 0 },
            engineDown: 1,
            observedAt: "2026-12-03T12:00:00Z",
            machine: null,
        };
        const serviceItems: ServicesPageData = {
            group: "engine", isAvailable: true, observedAt: "2026-12-03T12:00:00Z", items: [queue],
        };
        const view = mountSettings({
            props: { section: "services", groups: [general], isSetupRequired: false, serviceSummary, serviceItems },
        });
        await flushPromises();

        expect(reloads).toEqual([]);
        expect(view.get('[data-setting-group="services"]').text()).toContain("1 down");
        expect(view.get('[data-service-name="queue"]').text()).toContain("Exited (255)");
        expect(view.get('[data-service-name="queue"]').text()).toContain("Job worker");
        expect(view.get('[data-service-restarts]').text()).toBe("4");
        expect(view.get('[data-service-restarts]').classes()).toContain("text-tone-warn");
        expect(visits).toEqual([]);

        await view.get('[data-service-name="queue"]').trigger("click");
        await flushPromises();
        expect(visits.map(({ url, options }) => ({ url, only: options.only }))).toEqual([
            { url: serviceRoute.url({ group: "engine", service: "queue" }), only: ["service", "serviceGroup", "serviceLog"] },
        ]);
        await view.setProps({ service: "queue", serviceLog: { text: "queue failed", lineLimit: 1000 } });
        expect(view.get('[aria-label="Log for queue"] code').text()).toBe("queue failed");

        const agentsTab = view.get('[role="tablist"]').findAll('[role="tab"]')[1];
        expect(agentsTab.attributes("href")).toBe(serviceGroup.url("agents"));
        expect(agentsTab.attributes("only")).toBe("service,serviceGroup,serviceItems");

        await view.setProps({
            service: "",
            serviceGroup: "agents",
            serviceItems: { group: "agents", isAvailable: true, observedAt: null, items: [] },
        });
        expect(view.find('[aria-label="Log for queue"]').exists()).toBe(false);
        expect(view.find('[data-service-name="queue"]').exists()).toBe(false);
        expect(view.get('[role="tabpanel"]:not([style*="display: none"])').text()).toContain("No agent containers");
        view.unmount();
    });

    it("shows no items while the chosen group's own are on their way", async () => {
        const serviceSummary: ServiceSummaryData = {
            engine: { isAvailable: true, count: 1 },
            agents: { isAvailable: true, count: 0 },
            engineDown: 1,
            observedAt: "2026-12-03T12:00:00Z",
            machine: null,
        };
        const engineItems: ServicesPageData = {
            group: "engine", isAvailable: true, observedAt: "2026-12-03T12:00:00Z", items: [queue],
        };
        const view = mountSettings({
            props: { section: "services", groups: [general], isSetupRequired: false, serviceSummary, serviceItems: engineItems },
        });

        await view.setProps({ serviceGroup: "agents" });

        expect(view.find('[data-service-name="queue"]').exists()).toBe(false);
        expect(view.text()).not.toContain("No agent containers");
        view.unmount();
    });

    it("shows setup while the settings tables are unavailable", () => {
        const view = mountSettings({
            props: {
                section: "",
                groups: [],
                isSetupRequired: true,
            },
        });

        expect(view.get("[data-list-page-empty]").text()).toContain("Settings are being set up");
        expect(view.find("[data-list-page-items]").exists()).toBe(false);
    });
});
