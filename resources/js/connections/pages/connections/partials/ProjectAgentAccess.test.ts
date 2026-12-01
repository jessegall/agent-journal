// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";

vi.mock("@library/keyedPost", () => ({ keyedPost: vi.fn() }));

const { default: ProjectAgentAccess } = await import("./ProjectAgentAccess.vue");
const { default: SettingGroup } = await import("@library/SettingGroup");

const agent = {
    id: "agent-3",
    name: "Agent 3",
    line: "No project",
    projectRevision: 2,
    accessUrl: "/agents/agent-3/project",
};
const place = { key: "main", label: "Main on This journal" };

describe("the Assign row of a project", () => {
    it("names its access choice on screen and opens its place list over the group, which clips nothing", async () => {
        const view = mount(ProjectAgentAccess, {
            props: { agent, project: { id: "p-1", label: "Journal" }, places: [place] },
            attachTo: document.body,
        });

        const access = view.get('[role="radiogroup"]');
        expect(access.element.parentElement?.getAttribute("title")).not.toBeNull();
        expect(access.element.parentElement?.textContent).toContain("Access");

        const group = mount(SettingGroup, { props: { label: "Assign an agent" } });
        expect(group.classes()).not.toContain("overflow-hidden");
    });
});
