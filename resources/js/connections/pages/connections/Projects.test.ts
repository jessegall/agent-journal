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
        const view = mount(Projects, { props: { projects: [shop], shown: reader } });

        expect(view.get("[data-project-reader]").text()).toContain("Agents in this project");
        expect(view.get("[data-project-agent]").text()).toContain("Reader");
        expect(view.get("[data-project-agent]").text()).toContain("Read only");
    });

    it("shows that there is no project yet", () => {
        const view = mount(Projects, { props: { projects: [], shown: null } });

        expect(view.text()).toContain("No projects");
    });
});
