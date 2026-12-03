// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import Settings from "./Settings.vue";

const posts: { url: string; body: Record<string, unknown> }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    usePage: () => ({ url: "/settings", props: {} }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: {
        get: () => undefined,
        post: (url: string, body: Record<string, unknown>) => posts.push({ url, body }),
        on: () => () => undefined,
    },
}));
const { load, services, serviceLog } = vi.hoisted(() => ({
    load: vi.fn(),
    services: { key: "services" },
    serviceLog: { key: "service-log" },
}));
vi.mock("@library/loaders", () => ({ load, settingsServices: services, settingsServiceLog: serviceLog }));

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


const general = {
    owner: "core",
    revision: 4,
    key: "general",
    label: "General",
    description: "The journal's name",
    isSwitched: false,
    isOn: false,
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

describe("the Settings page", () => {
    beforeEach(() => {
        posts.length = 0;
        load.mockReset();
        load.mockImplementation(async (loader, input) => {
            if (loader === serviceLog) return { status: "ok", value: { text: "queue failed", lineLimit: 1000 } };
            return {
                status: "ok",
                value: {
                    group: input.group,
                    isAvailable: true,
                    observedAt: input.group === "engine" ? "2026-12-03T12:00:00Z" : null,
                    rows: input.group === "engine" ? [queue] : [],
                },
            };
        });
    });

    it("lists the groups, Off only on a switched-off one, and reads the first", () => {
        const switchedOff = { ...tasks, key: "domain_plans", label: "Plans", isOn: false };
        const view = mount(Settings, {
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
        const view = mount(Settings, {
            props: { section: "", groups: [general, tasks], isSetupRequired: false },
        });

        const lists = view.findAll("[data-setting-groups]");
        expect(view.text()).toContain("This journal");
        expect(view.text()).toContain("Domains");
        expect(lists[0]?.text()).toContain("General");
        expect(lists[1]?.text()).toContain("Tasks");
        expect(view.get("[data-setting-group='general']").text()).toContain("Journal");
        expect(view.get("[data-setting-group='domain_tasks']").text()).not.toContain("The journal's name");
    });

    it("saves a changed setting with its group's owner and revision, and resets a changed group", async () => {
        const view = mount(Settings, {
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

    it("marks a stopped service and opens only the log the owner chooses", async () => {
        const view = mount(Settings, { props: { section: "services", groups: [general], isSetupRequired: false } });
        await flushPromises();

        expect(view.get('[data-setting-group="services"]').text()).toContain("1 down");
        expect(view.get('[data-service-name="queue"]').text()).toContain("Exited (255)");
        expect(view.get('[data-service-name="queue"]').text()).toContain("Job worker");
        expect(view.get('[data-service-restarts]').text()).toBe("4");
        expect(view.get('[data-service-restarts]').classes()).toContain("text-tone-warn");
        expect(load).not.toHaveBeenCalledWith(serviceLog, expect.anything());

        await view.get('[data-service-name="queue"]').trigger("click");
        await flushPromises();
        expect(load).toHaveBeenCalledWith(serviceLog, { group: "engine", name: "queue" });
        expect(view.get('[aria-label="Log for queue"] code').text()).toBe("queue failed");

        await view.get('[role="tablist"]').findAll('[role="tab"]')[1].trigger("click");
        expect(view.find('[aria-label="Log for queue"]').exists()).toBe(false);
        expect(view.get('[role="tabpanel"]:not([style*="display: none"])').text()).toContain("No agent containers");
        view.unmount();
    });

    it("shows setup while the settings tables are unavailable", () => {
        const view = mount(Settings, {
            props: {
                section: "",
                groups: [],
                isSetupRequired: true,
            },
        });

        expect(view.find("[data-settings-setup]").exists()).toBe(true);
        expect(view.find("[data-setting-groups]").exists()).toBe(false);
    });
});
