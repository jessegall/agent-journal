// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import Projects from "./Projects.vue";
import type { ProjectReader } from "@library/CoreTypes";

const posts: { url: string; body: Record<string, unknown> }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: {
        props: ["href"],
        template: "<a :href='typeof href === `string` ? href : href.url'><slot /></a>",
    },
    router: {
        get: () => undefined,
        on: () => () => undefined,
        post: (url: string, body: Record<string, unknown>) => posts.push({ url, body }),
    },
}));
vi.mock("@library/keyedPost", () => ({
    keyedPost: (url: string, body: Record<string, unknown>) => posts.push({ url, body }),
}));

const shop = { id: "p-shop", key: "shop", label: "Shop" };
const reader: ProjectReader = {
    project: shop,
    assigned: {
        agents: [
            {
                id: "a-reader",
                name: "Reader",
                line: "Shop",
                projectRevision: 3,
                accessUrl: "/agents/a-reader/project/access",
            },
        ],
        page: 1,
        lastPage: 1,
    },
    others: {
        agents: [
            {
                id: "a-writer",
                name: "Writer",
                line: "No project",
                projectRevision: 5,
                accessUrl: "/agents/a-writer/project/access",
            },
        ],
        page: 1,
        lastPage: 1,
    },
    places: [{ key: "import:shop:direct", label: "Shop, project files" }],
    hasMorePlaces: false,
};

const LINK = "/connections/projects/link";

describe("the Projects page", () => {
    beforeEach(() => (posts.length = 0));

    it("reads the project shown with the agents in it and the ones to assign", () => {
        const view = mount(Projects, {
            props: { projects: [shop], shown: reader, connections: undefined, remoteProjects: undefined },
            attachTo: document.body,
        });

        expect(view.get("[data-project-reader]").text()).toContain("Agents in this project");
        expect(view.get("[data-project-agent='a-reader']").text()).toContain("Unassign");
        expect(view.get("[data-project-agent='a-writer']").text()).toContain("Assign");
    });

    it("unassigns an agent after asking once, sending the revision it saw", async () => {
        const view = mount(Projects, {
            props: { projects: [shop], shown: reader, connections: undefined, remoteProjects: undefined },
            attachTo: document.body,
        });
        const row = view.get("[data-project-agent='a-reader']");

        await row
            .findAll("button")
            .find((button) => button.text() === "Unassign")!
            .trigger("click");
        await flushPromises();
        const confirm = row
            .findAll("button")
            .filter((button) => button.text() === "Unassign")
            .at(-1)!;
        await confirm.trigger("click");

        expect(posts[0].body).toEqual({ seenRevision: 3, project: "p-shop", access: "off" });
    });

    it("shows that there is no project yet, with the way to link one", () => {
        const view = mount(Projects, { props: { projects: [], shown: null, connections: undefined, remoteProjects: undefined } });

        expect(view.text()).toContain("No projects");
        expect(view.get("[data-link-project]").attributes("href")).toBe(LINK);
    });

    it("offers to link another project beside the list", () => {
        const view = mount(Projects, {
            props: { projects: [shop], shown: reader, connections: undefined, remoteProjects: undefined },
        });

        expect(view.get("[data-link-project]").attributes("href")).toBe(LINK);
    });

    it("shows at its link address why the connected projects cannot be read, and saves the other-machines switch", async () => {
        posts.length = 0;
        const view = mount(Projects, {
            props: {
                projects: [shop],
                shown: null,
                connections: { refusal: "The journal's own address is set wrong." },
                remoteProjects: { owner: "core", group: "connected_projects", revision: 4, key: "remote_projects", isOn: false },
            },
        });

        expect(view.get("[data-project-links] [role='alert']").text()).toBe("The journal's own address is set wrong.");
        await view.get("[data-remote-projects]").trigger("click");
        await flushPromises();
        expect(posts.at(-1)?.body).toEqual({
            owner: "core",
            group: "connected_projects",
            revision: 4,
            remote_projects: "1",
        });
    });
});
