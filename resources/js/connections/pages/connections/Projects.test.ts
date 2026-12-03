// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Projects from "./Projects.vue";
import type { ProjectReader } from "@library/CoreTypes";

const pageState = vi.hoisted(() => ({ props: { errors: {} as Record<string, string> } }));
const visits = vi.hoisted(() => ({ visit: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: {
        props: ["href"],
        template: "<a :href='typeof href === `string` ? href : href.url'><slot /></a>",
    },
    router: {
        visit: visits.visit,
        get: () => undefined,
        on: () => () => undefined,
    },
    usePage: () => pageState,
}));


const shop = { id: "p-shop", key: "shop", label: "Shop" };
const reader: ProjectReader = {
    project: shop,
    assigned: {
        agents: [{ id: "a-reader", name: "Reader", line: "Works in its own worktree", worksHere: true, mode: "worktree" }],
        page: 1,
        lastPage: 1,
    },
    others: {
        agents: [
            { id: "a-writer", name: "Writer", line: "Works in scratch", worksHere: false, mode: null },
            { id: "a-mover", name: "Mover", line: "Works in another project", worksHere: false, mode: null },
        ],
        page: 1,
        lastPage: 1,
    },
    hasReadyFolder: false,
    isWritable: false,
    allowsWorktrees: false,
    worktreeDiagnostic: "not_a_plain_git_checkout",
    worktrees: {
        worktrees: [
            { id: "t-1", agentName: "Writer", branch: "journal/e/w", baseCommit: "abcdef123", path: ".journal/worktrees/e/w", status: "ready", diagnostic: null },
            { id: "t-2", agentName: "Mover", branch: "journal/e/m", baseCommit: null, path: ".journal/worktrees/e/m", status: "removed", diagnostic: null },
        ],
        page: 1,
        lastPage: 1,
    },
};

describe("the Projects page", () => {
    it("reads the project shown with the agents in it", () => {
        const view = mount(Projects, { props: { projects: [shop], shown: reader, exports: [] } });

        expect(view.get("[data-project-reader]").text()).toContain("Agents in this project");
        expect(view.get("[data-project-agent]").text()).toContain("Reader");
        expect(view.get("[data-project-agent]").text()).toContain("Works in its own worktree");
    });

    it("offers each other agent the folder once the project's folder is verified", () => {
        const view = mount(Projects, { props: { projects: [shop], shown: { ...reader, hasReadyFolder: true }, exports: [] } });

        expect(view.get("[data-project-others]").text()).toContain("Writer");
        expect(view.findAll("[data-give-folder]")).toHaveLength(2);
        expect(view.find("[data-remove-project]").exists()).toBe(true);
    });

    it("says why Git worktrees are not offered, and offers them with their note once they are", () => {
        const plain = mount(Projects, { props: { projects: [shop], shown: { ...reader, hasReadyFolder: true }, exports: [] } });
        const git = mount(Projects, {
            props: { projects: [shop], shown: { ...reader, hasReadyFolder: true, allowsWorktrees: true }, exports: [] },
        });

        expect(plain.get("[data-worktree-availability]").text()).toContain("not_a_plain_git_checkout");
        expect(plain.find("[data-project-mode='a-reader']").exists()).toBe(false);
        expect(git.find("[data-project-mode='a-reader']").exists()).toBe(true);
        expect(git.get("[data-worktree-note]").text()).toContain("shares the repository");
    });

    it("lists the agents' worktrees, removing a kept one and showing a removed one's branch", () => {
        const view = mount(Projects, { props: { projects: [shop], shown: reader, exports: [] } });

        const trees = view.findAll("[data-project-worktree]");
        expect(trees).toHaveLength(2);
        expect(trees[0]?.text()).toContain("Remove");
        expect(trees[1]?.text()).toContain("branch kept");
    });

    it("shows a refused change, such as agents still working in the project", () => {
        pageState.props.errors = { command: "End the project work and try again. Agents working in it: Agent 4" };
        const view = mount(Projects, { props: { projects: [shop], shown: reader, exports: [] } });
        pageState.props.errors = {};

        expect(view.get("[data-project-reader]").text()).toContain("Agents working in it: Agent 4");
    });

    it("says an agent reads a folder that did not pass the write check", () => {
        const readOnly = mount(Projects, { props: { projects: [shop], shown: { ...reader, hasReadyFolder: true }, exports: [] } });
        const writable = mount(Projects, {
            props: { projects: [shop], shown: { ...reader, hasReadyFolder: true, isWritable: true }, exports: [] },
        });

        expect(readOnly.find("[data-read-only-note]").exists()).toBe(true);
        expect(writable.find("[data-read-only-note]").exists()).toBe(false);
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
                    { id: "orchard", machinePath: "/srv/orchard", projectId: null, status: null, diagnostic: null, isBound: true },
                    { id: "books", machinePath: "/srv/my books", projectId: "p", status: "failed", diagnostic: "export_missing", isBound: true },
                    { id: "shop", machinePath: "/srv/shop", projectId: "q", status: "ready", diagnostic: null, isBound: true },
                    { id: "old", machinePath: "/srv/old", projectId: "r", status: "removed", diagnostic: null, isBound: true },
                ],
            },
        });

        const folders = view.findAll("[data-exported-folder]");
        expect(folders.map((folder) => folder.find("[data-connect-folder]").exists())).toEqual([true, true, true, false]);
        expect(folders[2]?.get("[data-connect-folder]").text()).toBe("Check again");
        expect(folders[3]?.find("[data-reattach-folder]").exists()).toBe(true);
        expect(folders[1]?.text()).toContain("export_missing");
        expect(folders[2]?.text()).toContain("Connected");
    });

    it("shows a folder waiting for the updater and why the updater refused one, and asks for another folder", async () => {
        const view = mount(Projects, {
            props: {
                projects: [shop],
                shown: reader,
                exports: [{ id: "books", machinePath: "/srv/books", projectId: null, status: null, diagnostic: null, isBound: false }],
                exportRefusal: "books is no directory",
            },
        });

        const waiting = view.get("[data-exported-folder]");
        expect(waiting.text()).toContain("Being added");
        expect(waiting.find("[data-connect-folder]").exists()).toBe(false);
        expect(view.get("[data-export-refusal]").text()).toBe("books is no directory");
        await view.get("[data-ask-folder]").trigger("submit");
        expect(visits.visit).toHaveBeenCalledWith("/connections/projects/folders", expect.objectContaining({ method: "post" }));
    });
});
