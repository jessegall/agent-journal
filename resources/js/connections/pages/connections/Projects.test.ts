// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Projects from "./Projects.vue";
import type { ProjectReader } from "@library/CoreTypes";

const pageState = vi.hoisted(() => ({ props: { errors: {} as Record<string, string> } }));
const visits = vi.hoisted(() => ({ visit: vi.fn(), post: vi.fn() }));

vi.mock("@library/loaders", () => ({
    connectionsGithubRepositories: { key: "connections.github-repositories" },
    LoaderCancelled: class extends Error {},
    load: () => Promise.resolve({
        status: "ok",
        value: { repositories: [{ id: "9000", fullName: "octo-owner/shop", isPrivate: true }], words: "", page: 1, hasNextPage: false },
    }),
}));

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    Link: {
        props: ["href"],
        template: "<a :href='typeof href === `string` ? href : href.url'><slot /></a>",
    },
    router: {
        visit: visits.visit,
        post: visits.post,
        get: () => undefined,
        reload: () => undefined,
        on: () => () => undefined,
    },
    usePage: () => pageState,
    useHttp: (data: object) => ({ ...data, post: () => Promise.resolve() }),
    useForm: (data: object) => ({ ...data, errors: {}, processing: false, post: () => undefined, reset: () => undefined }),
}));


/** The dialog draws in place, so the test reads what it shows. */
const DIALOG_INLINE = { stubs: { teleport: true } };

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
    isDisconnectable: false,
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

const githubAccount = { isConnected: false };

describe("the Projects page", () => {
    it("reads the project shown with the agents in it", () => {
        const view = mount(Projects, { props: { projects: [shop], shown: reader, machineFolders: [], exports: [], githubAccount } });

        expect(view.get("[data-project-reader]").text()).toContain("Agents in this project");
        expect(view.get("[data-project-agent]").text()).toContain("Reader");
        expect(view.get("[data-project-agent]").text()).toContain("Works in its own worktree");
    });

    it("names the computer and path of a project whose folder is on another computer, and offers to disconnect it", () => {
        const linkedFolder = { hostMachineName: "lees-mac", path: "/Users/lee/tunler", line: "The files stay on that computer." };
        const view = mount(Projects, {
            props: { projects: [shop], shown: { ...reader, isDisconnectable: true, linkedFolder }, machineFolders: [], exports: [], githubAccount },
        });

        expect(view.get("[data-linked-folder]").text()).toContain("/Users/lee/tunler");
        expect(view.get("[data-linked-folder]").text()).toContain("lees-mac");
        expect(view.get("[data-remove-project]").text()).toContain("Disconnect project");
    });

    it("offers each other agent the folder once the project's folder is verified", () => {
        const view = mount(Projects, {
            props: { projects: [shop], shown: { ...reader, hasReadyFolder: true, isDisconnectable: true }, machineFolders: [], exports: [], githubAccount },
        });

        expect(view.get("[data-project-others]").text()).toContain("Writer");
        expect(view.findAll("[data-give-folder]")).toHaveLength(2);
        expect(view.find("[data-remove-project]").exists()).toBe(true);
    });

    it("says why Git worktrees are not offered, and offers them with their note once they are", () => {
        const plain = mount(Projects, { props: { projects: [shop], shown: { ...reader, hasReadyFolder: true }, machineFolders: [], exports: [], githubAccount } });
        const git = mount(Projects, {
            props: { projects: [shop], shown: { ...reader, hasReadyFolder: true, allowsWorktrees: true }, machineFolders: [], exports: [], githubAccount },
        });

        expect(plain.get("[data-worktree-availability]").text()).toContain("not_a_plain_git_checkout");
        expect(plain.find("[data-project-mode='a-reader']").exists()).toBe(false);
        expect(git.find("[data-project-mode='a-reader']").exists()).toBe(true);
        expect(git.get("[data-worktree-note]").text()).toContain("shares the repository");
    });

    it("lists the agents' worktrees, removing a kept one and showing a removed one's branch", () => {
        const view = mount(Projects, { props: { projects: [shop], shown: reader, machineFolders: [], exports: [], githubAccount } });

        const trees = view.findAll("[data-project-worktree]");
        expect(trees).toHaveLength(2);
        expect(trees[0]?.text()).toContain("Remove");
        expect(trees[1]?.text()).toContain("branch kept");
    });

    it("shows a refused change, such as agents still working in the project", () => {
        pageState.props.errors = { command: "End the project work and try again. Agents working in it: Agent 4" };
        const view = mount(Projects, { props: { projects: [shop], shown: reader, machineFolders: [], exports: [], githubAccount } });
        pageState.props.errors = {};

        expect(view.get("[data-project-reader]").text()).toContain("Agents working in it: Agent 4");
    });

    it("says an agent reads a folder that did not pass the write check", () => {
        const readOnly = mount(Projects, { props: { projects: [shop], shown: { ...reader, hasReadyFolder: true }, machineFolders: [], exports: [], githubAccount } });
        const writable = mount(Projects, {
            props: { projects: [shop], shown: { ...reader, hasReadyFolder: true, isWritable: true }, machineFolders: [], exports: [], githubAccount },
        });

        expect(readOnly.find("[data-read-only-note]").exists()).toBe(true);
        expect(writable.find("[data-read-only-note]").exists()).toBe(false);
    });

    it("shows that there is no project yet", () => {
        const view = mount(Projects, { props: { projects: [], shown: undefined, machineFolders: [], exports: [], githubAccount } });

        expect(view.text()).toContain("No projects");
    });

    it("lists the exported folders as plain rows, and opens one that is no project yet with its action", async () => {
        const view = mount(Projects, {
            props: {
                projects: [shop],
                shown: reader,
                githubAccount, machineFolders: [], exports: [
                    { id: "orchard", name: "orchard", machinePath: "/srv/orchard", projectId: null, status: null, diagnostic: null, isBound: true },
                    { id: "books", name: "my books", machinePath: "/srv/my books", projectId: "p", status: "failed", diagnostic: "export_missing", isBound: true },
                    { id: "shop", name: "shop", machinePath: "/srv/shop", projectId: "p-shop", status: "ready", diagnostic: null, isBound: true },
                    { id: "old", name: "old", machinePath: "/srv/old", projectId: "r", status: "removed", diagnostic: null, isBound: true },
                ],
            },
        });

        expect(view.get("[data-project-reader]").get("[data-folder-action]").text()).toBe("Check again");

        const folders = view.findAll("[data-exported-folder]");
        expect(view.find("[data-exported-folder] button").exists()).toBe(false);
        expect(folders[1]?.text()).toContain("export_missing");

        await folders[0]?.trigger("click");
        expect(view.get("[data-folder-reader]").get("[data-folder-action]").text()).toBe("Connect");
        expect(folders[2]?.get("[data-exported-folder-status]").attributes("aria-label")).toBe("Connected");
    });

    it("connects a folder of this machine that waits, from the Add project dialog", async () => {
        const view = mount(Projects, {
            props: {
                projects: [shop],
                shown: reader,
                githubAccount, machineFolders: [], exports: [
                    { id: "notes", name: "notes", machinePath: "/srv/notes", projectId: null, status: null, diagnostic: null, isBound: true },
                    { id: "shop", name: "shop", machinePath: "/srv/shop", projectId: "q", status: "ready", diagnostic: null, isBound: true },
                ],
            },
            global: DIALOG_INLINE,
        });

        await view.get("[data-add-project]").trigger("click");
        const listed = view.findAll("[data-listed-folders] button");
        expect(listed.map((button) => button.text())).toEqual(["notes"]);
        await listed[0]?.trigger("click");

        expect(visits.visit).toHaveBeenLastCalledWith("/connections/projects/connect", expect.objectContaining({ method: "post" }));
    });

    it("opens GitHub on its own screen: the way to connect it, or the connected login", async () => {
        const unconnected = {
            isConnected: false,
            connectHref: "/integrations",
            tokenAddress: "/integrations/github/token",
            handoverAddress: "/integrations/github/handovers",
        };
        const view = mount(Projects, {
            props: { projects: [shop], shown: reader, machineFolders: [], exports: [], githubAccount: unconnected },
            global: DIALOG_INLINE,
        });
        await view.get("[data-add-project]").trigger("click");
        await view.get("[data-option='repository']").trigger("click");
        expect(view.findAll("[data-github-way] [data-account-connect-choices] [data-option]")).toHaveLength(2);

        const connected = { isConnected: true, login: "octo-owner", connectHref: "/integrations" };
        const linked = mount(Projects, {
            props: { projects: [shop], shown: reader, machineFolders: [], exports: [], githubAccount: connected },
            global: DIALOG_INLINE,
        });
        await linked.get("[data-add-project]").trigger("click");
        expect(linked.get("[data-option='repository']").text()).toContain("octo-owner");
        await linked.get("[data-option='repository']").trigger("click");
        expect(linked.get("[data-github-connected]").text()).toContain("octo-owner");
    });

    it("adds a project from the picked repository by sending it to the account's import address", async () => {
        const connected = { isConnected: true, login: "octo-owner", connectHref: "/integrations", importAddress: "/integrations/github/imports" };
        const view = mount(Projects, {
            props: { projects: [shop], shown: reader, machineFolders: [], exports: [], githubAccount: connected },
            global: DIALOG_INLINE,
        });
        await view.get("[data-add-project]").trigger("click");
        await view.get("[data-option='repository']").trigger("click");
        await flushPromises();
        expect(view.find("[data-add-repository]").exists()).toBe(false);

        await view.get("[data-repository='octo-owner/shop']").trigger("click");
        await view.get("[data-add-repository]").trigger("click");

        expect(visits.post).toHaveBeenCalledWith(
            "/integrations/github/imports",
            { repositoryId: "9000", fullName: "octo-owner/shop" },
            expect.objectContaining({ only: ["projects", "exports"] }),
        );
    });

    it("offers no folder chooser on a server, opens a way on its own screen, and goes back", async () => {
        const view = mount(Projects, {
            props: { projects: [shop], shown: reader, machineFolders: [], exports: [], githubAccount, isLocalInstallation: false },
            global: DIALOG_INLINE,
        });

        await view.get("[data-add-project]").trigger("click");
        expect(view.findAll("[data-option]").map((option) => option.attributes("data-option"))).toEqual(["repository", "cli"]);
        await view.get("[data-option='repository']").trigger("click");

        expect(view.find("[data-github-way]").exists()).toBe(true);
        expect(view.find("[data-link-project-ways]").exists()).toBe(false);
        await view.get("[data-way-back]").trigger("click");
        expect(view.find("[data-link-project-ways]").exists()).toBe(true);
    });

    it("shows the folder a command reported for the owner to confirm, and why the updater refused one", async () => {
        const view = mount(Projects, {
            props: {
                projects: [shop],
                shown: reader,
                githubAccount, machineFolders: [], exports: [{ id: "books", name: "books", machinePath: "/srv/books", projectId: null, status: null, diagnostic: null, isBound: false }],
                exportRefusal: "books is no directory",
                exportAttempt: { id: "a-1", status: "reported", folderName: null, hostMachineName: null, reportedPath: "/srv/my shop", expiresAt: "2026-12-03T12:00:00Z" },
            },
            global: DIALOG_INLINE,
        });

        expect(view.get("[data-exported-folder-status]").attributes("aria-label")).toBe("Waiting for the updater");
        expect(view.get("[data-export-refusal]").text()).toBe("books is no directory");
        await view.get("[data-add-project]").trigger("click");
        expect(view.get("[data-reported-path]").text()).toBe("/srv/my shop");
        await view.get("[data-confirm-folder-submit]").trigger("click");

        expect(visits.visit).toHaveBeenLastCalledWith("/connections/projects/folder-attempts/a-1/confirm", expect.objectContaining({ method: "post" }));
    });

    it("says in the dialog why a confirm was refused, such as a folder linked already", async () => {
        const view = mount(Projects, {
            props: {
                projects: [shop],
                shown: reader,
                machineFolders: [], exports: [], githubAccount,
                exportAttempt: { id: "a-1", status: "reported", folderName: null, hostMachineName: null, reportedPath: "/srv/my shop", expiresAt: "2026-12-03T12:00:00Z" },
            },
            global: DIALOG_INLINE,
        });
        await view.get("[data-add-project]").trigger("click");
        await view.get("[data-confirm-folder-submit]").trigger("click");
        const refusal = "This folder is linked already, as shop.";

        visits.visit.mock.lastCall?.[1].onError({ command: refusal });
        await view.vm.$nextTick();

        expect(view.get("[data-add-project-notice]").text()).toBe(refusal);
    });
});
