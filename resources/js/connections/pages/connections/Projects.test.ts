// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Projects from "./Projects.vue";
import type { ProjectReader } from "@library/CoreTypes";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: {
        props: ["href"],
        template: "<a :href='typeof href === `string` ? href : href.url'><slot /></a>",
    },
    router: {
        get: () => undefined,
        on: () => () => undefined,
    },
}));

const shop = { id: "p-shop", key: "shop", label: "Shop" };
const reader: ProjectReader = {
    project: shop,
    assigned: {
        agents: [{ id: "a-reader", name: "Reader", line: "Read only" }],
        page: 1,
        lastPage: 1,
    },
};

describe("the Projects page", () => {
    it("reads the project shown with the agents in it", () => {
        const view = mount(Projects, { props: { projects: [shop], shown: reader, exports: [] } });

        expect(view.get("[data-project-reader]").text()).toContain("Agents in this project");
        expect(view.get("[data-project-agent]").text()).toContain("Reader");
        expect(view.get("[data-project-agent]").text()).toContain("Read only");
    });

    it("shows that there is no project yet", () => {
        const view = mount(Projects, { props: { projects: [], shown: null, exports: [] } });

        expect(view.text()).toContain("No projects");
    });

    it("lists the exported folders, connecting a new one and retrying a failed one", () => {
        const view = mount(Projects, {
            props: {
                projects: [shop],
                shown: reader,
                exports: [
                    { id: "orchard", machinePath: "/srv/orchard", projectId: null, status: null, diagnostic: null },
                    { id: "books", machinePath: "/srv/my books", projectId: "p", status: "failed", diagnostic: "export_missing" },
                    { id: "shop", machinePath: "/srv/shop", projectId: "q", status: "ready", diagnostic: null },
                ],
            },
        });

        const folders = view.findAll("[data-exported-folder]");
        expect(folders.map((folder) => folder.find("[data-connect-folder]").exists())).toEqual([true, true, false]);
        expect(folders[1]?.text()).toContain("export_missing");
        expect(folders[2]?.text()).toContain("Connected");
    });
});
