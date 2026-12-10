// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { ProjectResource } from "@/generated/types/projects";

const page = reactive({
    url: "/tasks",
    props: {
        projects: [
            { id: "01jd8x0g9m3qz6v4k2t7r5w1ca", actorId: "actor-1", number: 1, name: "Journal", folder: "/journal" },
            { id: "01jd8x0g9m3qz6v4k2t7r5w1cb", actorId: "actor-1", number: 2, name: "Site", folder: "/site-a" },
            { id: "01jd8x0g9m3qz6v4k2t7r5w1cc", actorId: "actor-1", number: 3, name: "Site", folder: "/site-b" },
        ] as ProjectResource[],
        selectedProject: null as string | null,
        viewer: { type: "owner" as string, canShare: false },
    },
});
const visits: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => page,
    router: {
        on: () => undefined,
        cancelAll: () => undefined,
        visit: (address: string) => {
            visits.push(address);
            // The server draws the page again for the choice the visit names.
            page.props.selectedProject = window.sessionStorage.getItem("journal.project");
        },
    },
}));

import { shell } from "@shared/testing/shellTesting";

const { default: ProjectMenu } = await import("./ProjectMenu.vue");

describe("the project menu", () => {
    it("offers All projects first, then each project, with the number beside a shared name", () => {
        const view = mount(ProjectMenu, { props: { shell } });

        expect(view.get("button").text()).toContain("All projects");
        expect(view.findAll('[role="menuitemradio"]').map((item) => item.text())).toEqual([
            "All projectsevery project and Global",
            "Journal",
            "Site · 2",
            "Site · 3",
        ]);
    });

    it("draws its choice as a pill under a Projects heading", () => {
        const view = mount(ProjectMenu, { props: { shell } });

        expect(view.find('[role="group"]').text()).toContain("Projects");
        expect(view.find('[role="separator"]').exists()).toBe(true);
    });

    it("opens the same page under the project chosen", async () => {
        const view = mount(ProjectMenu, { props: { shell } });

        await view.findAll('[role="menuitemradio"]')[2].trigger("click");

        expect(visits).toEqual(["/"]);
        await view.vm.$nextTick();
        expect(view.get("button").text()).toContain("Site · 2");
    });

    it("is not drawn for a guest, to whom no projects are offered", () => {
        page.props.viewer.type = "guest";
        page.props.projects = [];

        expect(mount(ProjectMenu, { props: { shell } }).find("button").exists()).toBe(false);
    });
});
