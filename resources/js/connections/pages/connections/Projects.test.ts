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
        agents: [{ id: "a-reader", name: "Reader", line: "Read only", access: "read_only", waitingChangeId: null, canMoveHere: false, mode: "direct" }],
        page: 1,
        lastPage: 1,
    },
    others: {
        agents: [
            { id: "a-writer", name: "Writer", line: "Read only", access: "read_only", waitingChangeId: null, canMoveHere: true, mode: "worktree" },
            { id: "a-mover", name: "Mover", line: "Shop becomes read only once its session ends", access: "read_only", waitingChangeId: "c-1", canMoveHere: false, mode: "direct" },
        ],
        page: 1,
        lastPage: 1,
    },
    isGrantable: false,
    isWritable: false,
    allowsWorktrees: false,
    worktreeDiagnostic: "not_a_plain_git_checkout",
};

describe("the Projects page", () => {
    it("reads the project shown with the agents in it", () => {
        const view = mount(Projects, { props: { projects: [shop], shown: reader, exports: [] } });

        expect(view.get("[data-project-reader]").text()).toContain("Agents in this project");
        expect(view.get("[data-project-agent]").text()).toContain("Reader");
        expect(view.get("[data-project-agent]").text()).toContain("Read only");
    });

    it("lets the owner set each agent's access once the project's folder is verified", () => {
        const view = mount(Projects, { props: { projects: [shop], shown: { ...reader, isGrantable: true }, exports: [] } });

        expect(view.get("[data-project-others]").text()).toContain("Writer");
        expect(view.find("[data-project-grant='a-writer']").exists()).toBe(true);
        expect(view.find("[data-project-grant='a-reader']").exists()).toBe(true);
        expect(view.findAll("[data-move-here]")).toHaveLength(1);
        expect(view.findAll("[data-cancel-change]")).toHaveLength(1);
        expect(view.find("[data-remove-project]").exists()).toBe(true);
    });

    it("says why Git worktrees are not offered, and offers them with their note once they are", () => {
        const plain = mount(Projects, { props: { projects: [shop], shown: { ...reader, isGrantable: true }, exports: [] } });
        const git = mount(Projects, {
            props: { projects: [shop], shown: { ...reader, isGrantable: true, allowsWorktrees: true }, exports: [] },
        });

        expect(plain.get("[data-worktree-availability]").text()).toContain("not_a_plain_git_checkout");
        expect(git.find("[data-project-mode='a-writer']").exists()).toBe(true);
        expect(git.get("[data-worktree-note]").text()).toContain("shares the repository");
    });

    it("asks once before an agent may write to a folder that passed the write check", async () => {
        const view = mount(Projects, {
            props: { projects: [shop], shown: { ...reader, isGrantable: true, isWritable: true }, exports: [] },
        });

        await view.get("[data-project-grant='a-writer']").findAll("button").at(-1)?.trigger("click");

        expect(view.find("[data-writes-warning]").exists()).toBe(true);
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
                    { id: "old", machinePath: "/srv/old", projectId: "r", status: "removed", diagnostic: null },
                ],
            },
        });

        const folders = view.findAll("[data-exported-folder]");
        expect(folders.map((folder) => folder.find("[data-connect-folder]").exists())).toEqual([true, true, false, false]);
        expect(folders[3]?.find("[data-reattach-folder]").exists()).toBe(true);
        expect(folders[1]?.text()).toContain("export_missing");
        expect(folders[2]?.text()).toContain("Connected");
    });
});
