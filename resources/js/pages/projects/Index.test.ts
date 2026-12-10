// @vitest-environment happy-dom
import { projectConnection } from "@components/projects/projectConnection.fixture";
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import Projects from "./Index.vue";
import { listPageLayout } from "@layouts/listPage.fixture";
import type { ProjectExportAttemptData, ProjectExportListItemData, ProjectHeaderData, ProjectShowPage } from "@shared/CoreTypes";
import { PROJECT_READER_PROPS } from "@shared/projectReaderProps";
import ProjectReader from "./partials/ProjectReader.vue";

const pageState = vi.hoisted(() => ({
    props: {
        errors: {} as Record<string, string>,
        installation: { name: "Journal", version: "6", host: "journal.example.com", isHosted: true, isDevelopment: false, projectConnection: undefined as typeof projectConnection | undefined },
    },
}));
const visits = vi.hoisted(() => ({ visit: vi.fn(), post: vi.fn() }));
const issues = vi.hoisted(() => vi.fn(() => Promise.resolve()));
// Inertia's useHttp for the page's own posts and for the repository picker, which reads one page of repositories.
const repositoryReads = vi.hoisted(() => ({
    useHttp: (data: object) => {
        const http = {
            ...data,
            processing: false,
            post: issues,
            cancel: () => undefined,
            transform: () => http,
            get: (_url: string, options: { onSuccess: (page: unknown) => void }) => {
                const shop = { id: "9000", fullName: "octo-owner/shop", isPrivate: true, description: null, updatedAt: null };
                options.onSuccess({ repositories: [shop], words: "", page: 1, hasNextPage: false, nextPage: null });

                return Promise.resolve();
            },
        };

        return http;
    },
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
    useHttp: repositoryReads.useHttp,
    useForm: (data: object) => ({ ...data, errors: {}, processing: false, post: () => undefined, reset: () => undefined }),
}));


/** The dialog draws in place, so the test reads what it shows. */
const DIALOG_INLINE = { stubs: { teleport: true } };

const shop = { id: "p-shop", key: "shop", label: "Shop" };
const header: ProjectHeaderData = {
    project: shop,
    hasReadyFolder: false,
    isDisconnectable: false,
    isWritable: false,
    allowsWorktrees: false,
    worktreeDiagnostic: "not_a_plain_git_checkout",
};
const readerProps: Pick<ProjectShowPage, "assignedAgents" | "otherAgents" | "worktrees"> = {
    assignedAgents: {
        agents: [{ id: "a-reader", name: "Reader", line: "Works in its own worktree", worksHere: true, mode: "worktree", isMain: true }],
        pager: listPageLayout().results.pager,
    },
    otherAgents: {
        agents: [
            { id: "a-writer", name: "Writer", line: "Works in scratch", worksHere: false, mode: null, isMain: false },
            { id: "a-mover", name: "Mover", line: "Works in another project", worksHere: false, mode: null, isMain: false },
        ],
        pager: listPageLayout().results.pager,
    },
    worktrees: {
        worktrees: [
            { id: "t-1", agentName: "Writer", branch: "journal/e/w", baseCommit: "abcdef123", path: ".journal/worktrees/e/w", status: "ready", diagnostic: null },
            { id: "t-2", agentName: "Mover", branch: "journal/e/m", baseCommit: null, path: ".journal/worktrees/e/m", status: "removed", diagnostic: null },
        ],
        pager: listPageLayout().results.pager,
    },
};

const githubAccount = { isConnected: false };

type ProjectProps = InstanceType<typeof Projects>["$props"];
type ProjectMount = { props: Omit<ProjectProps, "results" | "frame" | "filters" | "selectedKey"> & { projects: { id: string; label: string }[] }; global?: typeof DIALOG_INLINE };

function mountProjects({ props: { projects, ...props }, global }: ProjectMount) {
    const rows = props.exportItems.map(folder => ({
        key: folder.projectId ?? `export:${folder.id}`,
        label: folder.name,
        line: folder.machinePath,
        href: null,
        icon: null,
        mark: null,
        markLabel: null,
    }));
    for (const project of projects.filter(project => !rows.some(row => row.key === project.id))) {
        rows.push({ key: project.id, label: project.label, line: "No folder", href: null, icon: null, mark: null, markLabel: null });
    }

    return mount(Projects, {
        props: {
            ...props,
            ...listPageLayout({
                title: "Projects",
                note: props.exportRefusal ?? null,
                items: rows,
                actions: {
                    menuLabel: "More actions",
                    primary: { label: "Add project", icon: null, href: null, dialog: "add-project", options: [], isDrafted: false, optionsLabel: null, only: [] },
                    secondary: [],
                    menu: [],
                },
                empty: { title: "No projects", icon: "folder", text: "Add a folder or repository to get started." },
            }),
        },
        global,
    });
}

function mountReader(changes: Partial<ProjectHeaderData> = {}, projectFolder: ProjectExportListItemData | null = null) {
    return mount(ProjectReader, { props: { ...readerProps, project: { ...header, ...changes }, projectFolder } });
}

pageState.props.installation.projectConnection = projectConnection;

describe("the Projects page", () => {
    afterEach(() => {
        vi.unstubAllGlobals();
        pageState.props.installation.isHosted = true;
    });

    it("reads the project shown with the agents in it", () => {
        const view = mountReader();

        expect(view.get("[data-project-reader]").text()).toContain("Agents in this project");
        expect(view.get("[data-project-agent]").text()).toContain("Reader");
        expect(view.get("[data-project-agent]").text()).toContain("Works in its own worktree");
    });

    it("names the machine and path of a project whose folder is on another machine, and offers to disconnect it", () => {
        const linkedFolder = { hostMachineName: "lees-mac", path: "/Users/lee/tunler", line: "The files stay on that machine." };
        const view = mountReader({ isDisconnectable: true, linkedFolder });

        expect(view.get("[data-linked-folder]").text()).toContain("/Users/lee/tunler");
        expect(view.get("[data-linked-folder]").text()).toContain("lees-mac");
        expect(view.get("[data-remove-project]").text()).toContain("Disconnect project");
    });

    it("offers each other agent the folder once the project's folder is verified", () => {
        const view = mountReader({ hasReadyFolder: true, isDisconnectable: true });

        expect(view.get("[data-project-others]").text()).toContain("Writer");
        expect(view.findAll("[data-give-folder]")).toHaveLength(2);
        expect(view.find("[data-remove-project]").exists()).toBe(true);
    });

    it("says why Git worktrees are not offered, and offers them with their note once they are", () => {
        const plain = mountReader({ hasReadyFolder: true });
        const git = mountReader({ hasReadyFolder: true, allowsWorktrees: true });

        expect(plain.get("[data-worktree-availability]").text()).toContain("not_a_plain_git_checkout");
        expect(plain.find("[data-project-mode='a-reader']").exists()).toBe(false);
        expect(git.find("[data-project-mode='a-reader']").exists()).toBe(true);
        expect(git.get("[data-worktree-note]").text()).toContain("shares the repository");
    });

    it("lists the agents' worktrees, removing a kept one and showing a removed one's branch", () => {
        const view = mountReader();

        const trees = view.findAll("[data-project-worktree]");
        expect(trees).toHaveLength(2);
        expect(trees[0]?.text()).toContain("Remove");
        expect(trees[1]?.text()).toContain("branch kept");
    });

    it("shows a refused change, such as agents still working in the project", () => {
        pageState.props.errors = { command: "End the project work and try again. Agents working in it: Agent 4" };
        const view = mountReader();
        pageState.props.errors = {};

        expect(view.get("[data-project-reader]").text()).toContain("Agents working in it: Agent 4");
    });

    it("says an agent reads a folder that did not pass the write check", () => {
        const readOnly = mountReader({ hasReadyFolder: true });
        const writable = mountReader({ hasReadyFolder: true, isWritable: true });

        expect(readOnly.find("[data-read-only-note]").exists()).toBe(true);
        expect(writable.find("[data-read-only-note]").exists()).toBe(false);
    });

    it("shows that there is no project yet", () => {
        const view = mountProjects({ props: { projects: [], machineFolders: [], exportItems: [], githubAccount } });

        expect(view.text()).toContain("No projects");
    });

    it("lists the exported folders as plain rows, and opens one that is no project yet with its action", async () => {
        const view = mountProjects({
            props: {
                projects: [shop],
                githubAccount, machineFolders: [], exportItems: [
                    { id: "orchard", name: "orchard", machinePath: "/srv/orchard", projectId: null, status: null, diagnostic: null, isBound: true },
                    { id: "books", name: "my books", machinePath: "/srv/my books", projectId: "p", status: "failed", diagnostic: "export_missing", isBound: true },
                    { id: "shop", name: "shop", machinePath: "/srv/shop", projectId: "p-shop", status: "ready", diagnostic: null, isBound: true },
                    { id: "old", name: "old", machinePath: "/srv/old", projectId: "r", status: "removed", diagnostic: null, isBound: true },
                ],
            },
        });

        const exports = view.props("exportItems") as ProjectExportListItemData[];
        const shopFolder = exports.find((folder) => folder.projectId === shop.id) ?? null;
        expect(mountReader({}, shopFolder).get("[data-folder-action]").text()).toBe("Check again");

        const folders = view.findAll("[data-exported-folder]");
        expect(view.find("[data-exported-folder] button").exists()).toBe(false);
        expect(folders[1]?.text()).toContain("export_missing");

        await folders[0]?.trigger("click");
        expect(view.get("[data-folder-reader]").get("[data-folder-action]").text()).toBe("Connect");
        expect(folders[2]?.get("[data-exported-folder-status]").attributes("aria-label")).toBe("Connected");
    });

    it("connects a folder of this machine that waits, from the Add project dialog", async () => {
        pageState.props.installation.isHosted = false;
        const view = mountProjects({
            props: {
                projects: [shop],
                githubAccount, machineFolders: [], exportItems: [
                    { id: "notes", name: "notes", machinePath: "/srv/notes", projectId: null, status: null, diagnostic: null, isBound: true },
                    { id: "shop", name: "shop", machinePath: "/srv/shop", projectId: "q", status: "ready", diagnostic: null, isBound: true },
                ],
            },
            global: DIALOG_INLINE,
        });

        await view.get("[data-page-primary]").trigger("click");
        await view.get("[data-way='folder']").trigger("click");
        const listed = view.findAll("[data-listed-folders] button");
        expect(listed.map((button) => button.text())).toEqual(["notes"]);
        await listed[0]?.trigger("click");

        expect(visits.visit).toHaveBeenLastCalledWith("/connections/projects/connect", expect.objectContaining({ method: "post" }));
        expect(view.get("[data-connecting-folder]").text()).toBe(projectConnection.connectingFolder);
    });

    it("opens GitHub on its own screen: the way to connect it, or the connected login", async () => {
        const unconnected = {
            isConnected: false,
            connectHref: "/integrations",
            tokenAddress: "/integrations/github/token",
            handoverAddress: "/integrations/github/handovers",
        };
        const view = mountProjects({
            props: { projects: [shop], machineFolders: [], exportItems: [], githubAccount: unconnected },
            global: DIALOG_INLINE,
        });
        await view.get("[data-page-primary]").trigger("click");
        await view.get("[data-way='repository']").trigger("click");
        expect(view.findAll("[data-github-way] [data-account-connect-choices] [data-option]")).toHaveLength(2);

        const connected = { isConnected: true, login: "octo-owner", connectHref: "/integrations" };
        const linked = mountProjects({
            props: { projects: [shop], machineFolders: [], exportItems: [], githubAccount: connected },
            global: DIALOG_INLINE,
        });
        await linked.get("[data-page-primary]").trigger("click");
        await linked.get("[data-way='repository']").trigger("click");
        expect(linked.get("[data-github-connected]").text()).toContain("octo-owner");
    });

    it("adds a project from the repository picked by sending it to the account's import address", async () => {
        const connected = { isConnected: true, login: "octo-owner", connectHref: "/integrations", importAddress: "/integrations/github/imports" };
        const view = mountProjects({
            props: { projects: [shop], machineFolders: [], exportItems: [], githubAccount: connected },
            global: DIALOG_INLINE,
        });
        await view.get("[data-page-primary]").trigger("click");
        await view.get("[data-way='repository']").trigger("click");
        await flushPromises();
        await view.get("[data-repository='octo-owner/shop']").trigger("click");

        expect(visits.post).toHaveBeenCalledWith(
            "/integrations/github/imports",
            { repositoryId: "9000", fullName: "octo-owner/shop" },
            expect.objectContaining({ only: ["projects", "exportItems", "githubAccount", "results", "selectedKey", ...PROJECT_READER_PROPS] }),
        );
    });

    it("draws live clone progress and lets the owner stop that clone", async () => {
        const account = { ...githubAccount, isConnected: true, importAddress: "/integrations/github/imports" };
        const view = mountProjects({
            props: { projects: [shop], machineFolders: [], exportItems: [], githubAccount: account },
            global: DIALOG_INLINE,
        });
        await view.get("[data-page-primary]").trigger("click");
        await view.get("[data-way='repository']").trigger("click");
        await flushPromises();
        await view.get("[data-repository='octo-owner/shop']").trigger("click");

        const latestImport = {
            id: "clone-1",
            repositoryId: "9000",
            fullName: "octo-owner/shop",
            folder: "clone-shop",
            status: "cloning",
            hasEnded: false,
            failure: null,
            failureOutput: [],
            progress: { percent: 42, received: "8 MiB" },
            stopAddress: "/integrations/github/imports/clone-1/cancel",
        };
        await view.setProps({ githubAccount: { ...account, latestImport } });

        expect(view.get('[role="progressbar"]').attributes("aria-valuenow")).toBe("42");
        expect(view.get("[data-repository-import]").text()).toContain("8 MiB");
        const stop = view.findAll("button").find(button => button.text() === "Stop the clone");
        await stop?.trigger("click");
        expect(visits.visit).toHaveBeenLastCalledWith(latestImport.stopAddress, expect.objectContaining({ method: "post" }));
    });

    it("asks for a one-time command on the folder way of a journal on this machine", async () => {
        pageState.props.installation.isHosted = false;
        const view = mountProjects({
            props: { projects: [shop], machineFolders: [], exportItems: [], githubAccount },
            global: DIALOG_INLINE,
        });
        await view.get("[data-page-primary]").trigger("click");

        expect(view.findAll("[data-way]").map((way) => way.attributes("data-way"))).toEqual(["repository", "folder"]);
        await view.get("[data-way='folder']").trigger("click");
        expect(issues).toHaveBeenLastCalledWith("/connections/projects/folder-attempts", expect.anything());
    });

    it("offers no folder chooser on a server, opens a way on its own screen, and goes back", async () => {
        const view = mountProjects({
            props: { projects: [shop], machineFolders: [], exportItems: [], githubAccount },
            global: DIALOG_INLINE,
        });

        await view.get("[data-page-primary]").trigger("click");
        expect(view.findAll("[data-way]").map((way) => way.attributes("data-way"))).toEqual(["repository", "cli"]);
        await view.get("[data-way='repository']").trigger("click");

        expect(view.find("[data-github-way]").exists()).toBe(true);
        expect(view.find("[data-link-project-ways]").exists()).toBe(false);
        await view.get("[data-way-back]").trigger("click");
        expect(view.find("[data-link-project-ways]").exists()).toBe(true);
    });

    it("shows the folder a command reported for the owner to confirm, and why the updater refused one", async () => {
        const view = mountProjects({
            props: {
                projects: [shop],
                githubAccount, machineFolders: [], exportItems: [{ id: "books", name: "books", machinePath: "/srv/books", projectId: null, status: null, diagnostic: null, isBound: false }],
                exportRefusal: "books is no directory",
                exportAttempt: { id: "a-1", status: "reported", folderName: null, hostMachineName: null, reportedPath: "/srv/my shop", expiresAt: "2026-12-03T12:00:00Z" },
            },
            global: DIALOG_INLINE,
        });

        expect(view.get("[data-exported-folder-status]").attributes("aria-label")).toBe("Waiting for the updater");
        expect(view.get("[data-list-page-note]").text()).toBe("books is no directory");
        await view.get("[data-page-primary]").trigger("click");
        expect(view.get("[data-reported-path]").text()).toBe("/srv/my shop");
        await view.get("[data-confirm-folder-submit]").trigger("click");

        expect(visits.visit).toHaveBeenLastCalledWith("/connections/projects/folder-attempts/a-1/confirm", expect.objectContaining({ method: "post" }));
    });

    it("replaces the page once when the open request ends or another takes its place, and not for the same one", async () => {
        const attempt: ProjectExportAttemptData = { id: "a-1", status: "waiting", folderName: null, hostMachineName: null, reportedPath: null, expiresAt: "2026-12-03T12:00:00Z" };
        const view = mountProjects({
            props: { projects: [shop], githubAccount, machineFolders: [], exportItems: [], exportAttempt: attempt, exportAvailability: "a-1" },
            global: DIALOG_INLINE,
        });
        visits.visit.mockClear();

        await view.setProps({ exportAvailability: "a-1" });
        expect(visits.visit).not.toHaveBeenCalled();

        await view.setProps({ exportAvailability: null });
        expect(visits.visit).toHaveBeenCalledTimes(1);
        expect(visits.visit).toHaveBeenCalledWith(window.location.href, { replace: true, preserveScroll: true });

        await view.setProps({ exportAttempt: null });
        expect(visits.visit).toHaveBeenCalledTimes(1);
    });

    it("says in the dialog why a confirm was refused, such as a folder linked already", async () => {
        const view = mountProjects({
            props: {
                projects: [shop],
                machineFolders: [], exportItems: [], githubAccount,
                exportAttempt: { id: "a-1", status: "reported", folderName: null, hostMachineName: null, reportedPath: "/srv/my shop", expiresAt: "2026-12-03T12:00:00Z" },
            },
            global: DIALOG_INLINE,
        });
        await view.get("[data-page-primary]").trigger("click");
        await view.get("[data-confirm-folder-submit]").trigger("click");
        const refusal = "This folder is linked already, as shop.";

        visits.visit.mock.lastCall?.[1].onError({ command: refusal });
        await view.vm.$nextTick();

        expect(view.get("[data-add-project-notice]").text()).toBe(refusal);
    });
});
