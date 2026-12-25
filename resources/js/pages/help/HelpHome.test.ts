// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/inertiaPage")).standInInertia());

const { default: HelpHome } = await import("./HelpHome.vue");
const { default: MissingTool } = await import("./MissingTool.vue");

it("leads to every subject, and to each part for those who build with how much it holds", () => {
    const view = mount(HelpHome, {
        props: {
            subjects: [{ label: "Tasks", href: "/help/subjects/tasks/start", icon: "todos", note: null, mark: null }],
            areas: [{ label: "Tools", href: "/help/tools", icon: "code", note: "160 tools", mark: null }],
        },
    });

    expect(view.get("[data-help-subject]").attributes("href")).toBe("/help/subjects/tasks/start");
    expect(view.get("[data-help-area]").text()).toBe("Tools160 tools");
});

it("says that a tool is gone and which ones are close to it", () => {
    const view = mount(MissingTool, {
        props: {
            missingTool: {
                name: "tasks_make",
                listHref: "/help/tools",
                similar: [{ name: "tasks_create", description: "Creates a task.", href: "/help/tools/tasks_create" }],
            },
        },
    });

    expect(view.get("[data-reading-state]").text()).toContain("tasks_make");
    expect(view.get("[data-reading-state] a").attributes("href")).toBe("/help/tools");
    expect(view.get("[data-tool-line]").attributes("href")).toBe("/help/tools/tasks_create");
});
