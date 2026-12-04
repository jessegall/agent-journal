// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { ProjectsPage } from "@shared/CoreTypes";

type Outcome = {
    onAccepted: (flash: Record<string, unknown>) => void;
    onRefused: (reason: string | null) => void;
    onUncertain: () => void;
    onFinish: () => void;
};

const posts: Array<{ url: string; body: Record<string, unknown>; key: string; outcome: Outcome }> = [];
let signedIn = true;
let profileReady = true;
const visits: string[] = [];
const projectDialogProps = reactive<Partial<Pick<ProjectsPage, "exports" | "githubAccount" | "isLocalInstallation">>>({});
const reloads: Array<{ only: string[]; onSuccess: () => Promise<void>; onFinish: () => void }> = [];
enableAutoUnmount(afterEach);

/** The accounts the start offers: both signed in, or none while no account is signed in. */
function shownAccounts() {
    if (!signedIn) {
        return [];
    }

    return [
        {
            id: "acc-1",
            label: "Work (Max)",
            isDefault: true,
            unavailableReason: null,
            unavailableSentence: null,
            expiresAt: null,
            signInRevision: 3,
            isStartDefault: true,
            startModel: "sonnet",
            startEffort: "medium",
        },
        {
            id: "acc-2",
            label: "Home (Pro)",
            isDefault: false,
            unavailableReason: null,
            unavailableSentence: null,
            expiresAt: null,
            signInRevision: 1,
            isStartDefault: false,
            startModel: "opus",
            startEffort: "low",
        },
    ];
}

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    router: {
        visit: (url: string) => visits.push(url),
        reload: (options: (typeof reloads)[number]) => reloads.push(options),
        on: () => () => undefined,
    },
    useHttp: () => ({ processing: false }),
    usePage: () => ({
        url: "/",
        get props() {
            return {
                viewer: { type: "owner", id: "user-dialog" },
                installation: { name: "Journal", version: "6" },
                drivers: [
                    {
                        family: "claude-code",
                        aliases: [],
                        label: "Claude Code",
                        models: ["sonnet", "opus"],
                        efforts: ["low", "medium"],
                        defaultEffort: "medium",
                    },
                    {
                        family: "codex",
                        aliases: [],
                        label: "Codex",
                        models: ["gpt"],
                        efforts: ["medium"],
                        defaultEffort: "medium",
                    },
                ],
                startAccounts: profileReady
                    ? [
                          {
                              driver: "claude-code",
                              defaultModel: "sonnet",
                              preferredDriver: null,
                              accounts: shownAccounts(),
                          },
                      ]
                    : [],
                ...projectDialogProps,
            };
        },
    }),
}));
vi.mock("@shared/keyedPost", () => ({
    keyedPost: (url: string, body: Record<string, unknown>, key: string, outcome: Outcome) =>
        posts.push({ url, body, key, outcome }),
}));
vi.mock("@shared/sessionStarts", () => ({
    startAgent: { url: () => "/agents/start" },
    accountsPage: { url: () => "/accounts" },
}));
const { default: NewChatForm } = await import("./NewChatForm.vue");

function formText(view: ReturnType<typeof form>): string {
    return view.get("[data-agent-card]").text();
}

function form() {
    return mount(NewChatForm, {
        attachTo: document.body,
        props: {
            agentName: "Agent 4",
            profiles: [{ key: "agent", label: "Main agent", description: "Talks with you." }],
            selectedProfileKey: "agent",
            selectedProjectId: null,
            projectChoices: [
                { id: "project-one", label: "Library", isReady: true, allowsWorktrees: true },
                { id: "project-two", label: "Manual", isReady: true, allowsWorktrees: true },
                { id: "project-waiting", label: "Archive", isReady: false, allowsWorktrees: false },
            ],
        },
    });
}

describe("the New chat form", () => {
    beforeEach(() => {
        posts.length = 0;
        reloads.length = 0;
        delete projectDialogProps.exports;
        delete projectDialogProps.githubAccount;
        delete projectDialogProps.isLocalInstallation;
        signedIn = true;
        profileReady = true;
        localStorage.clear();
        sessionStorage.clear();
    });

    afterEach(() => vi.clearAllMocks());

    it("opens on the defaults, the account new agents start on with its model and effort, and makes nothing", async () => {
        const view = form();
        await flushPromises();

        expect(posts).toHaveLength(0);
        expect(view.get("[data-agent-card]").text()).toContain("Work (Max)");
        expect(view.get("[data-agent-settings]").text()).toBe("sonnet · medium");
        expect(view.find("[data-agent-default]").exists()).toBe(true);
        expect(view.get("[data-new-chat-title] input, input[data-new-chat-title]").attributes("placeholder")).toBe(
            "Agent 4",
        );
    });

    it("starts the chat in one request with its name and no first message", async () => {
        const view = form();
        await flushPromises();
        await view.get("[data-new-chat-title] input, input[data-new-chat-title]").setValue("Fix the queue");
        expect(view.find("[data-new-chat-message]").exists()).toBe(false);
        expect(view.get("form [data-new-chat-actions] button[type=submit]").text()).toBe("Start");

        await view.get("form").trigger("submit");
        posts[0].outcome.onFinish();

        expect(posts[0].body).toEqual({
            name: "Fix the queue",
            driver: "claude-code",
            accountId: "acc-1",
            model: "sonnet",
            effort: "medium",
            profileKey: "agent",
            projects: [],
            mainProjectId: null,
        });
        expect(posts[0].body).not.toHaveProperty("firstMessage");
    });

    it("selects several projects and sends the chosen starting folder", async () => {
        const view = form();
        await view.get("[data-open-project-picker]").trigger("click");
        await view.get('[role="switch"][aria-label="Library"]').trigger("click");
        await view.get('[role="switch"][aria-label="Manual"]').trigger("click");
        const rows = view.findAll("[data-project-choice]");
        await rows[1].get("[data-starts-here]").trigger("click");
        await rows[0].get('[data-segment="worktree"]').trigger("click");
        await view.get("form").trigger("submit");

        expect(view.find('[role="switch"][aria-label="Archive"]').exists()).toBe(false);
        expect(posts[0].body).toMatchObject({
            mainProjectId: "project-two",
            projects: [
                { projectId: "project-one", mode: "worktree" },
                { projectId: "project-two", mode: "direct" },
            ],
        });
    });

    it("opens the shared Add project dialog and offers a newly available project", async () => {
        const view = form();
        await view.setProps({ projectChoices: [] });

        expect(view.get('[data-new-chat-row="project"]').text()).toContain("Project");
        await view.get("[data-create-project]").trigger("click");
        expect(reloads[0].only).toEqual(["exports", "exportAttempt", "isLocalInstallation", "githubAccount", "folderSearch"]);

        projectDialogProps.exports = [];
        projectDialogProps.githubAccount = { isConnected: false };
        projectDialogProps.isLocalInstallation = false;
        await reloads[0].onSuccess();
        reloads[0].onFinish();
        await flushPromises();
        expect(document.body.querySelector("[data-add-project-dialog]")).not.toBeNull();

        await view.setProps({
            projectChoices: [{ id: "project-new", label: "New folder", isReady: true, allowsWorktrees: false }],
        });
        await view.get("[data-open-project-picker]").trigger("click");
        expect(view.get('[role="switch"][aria-label="New folder"]').exists()).toBe(true);
    });

    it("starts on another account with that account's own model and effort once it is chosen", async () => {
        const view = form();
        await flushPromises();
        await view.get("[data-agent-card]").trigger("click");
        await flushPromises();
        await view.get('[data-agent-account="acc-2"]').trigger("click");

        await view.get("form").trigger("submit");

        expect(view.find("[data-agent-default]").exists()).toBe(false);
        expect(posts[0].body).toMatchObject({ accountId: "acc-2", model: "opus", effort: "low" });
    });

    it("keeps the choice as a draft while the user changes the defaults on Accounts, and opens on it once", async () => {
        visits.length = 0;
        const view = form();
        await flushPromises();
        await view.get("[data-agent-card]").trigger("click");
        await flushPromises();
        await view.get('[data-agent-account="acc-2"]').trigger("click");

        await view.get("[data-change-defaults]").trigger("click");

        expect(visits).toEqual(["/accounts"]);
        expect(formText(form())).toContain("Home (Pro)");
        expect(formText(form())).toContain("Work (Max)");
    });

    it("offers the Accounts link in the open Agent list for unsigned drivers", async () => {
        const view = form();
        await flushPromises();
        expect(view.find("[data-add-account]").exists()).toBe(false);

        await view.get("[data-agent-card]").trigger("click");
        await flushPromises();

        expect(view.get("[data-add-account]").attributes("href")).toBe("/accounts");
        expect(view.findAll("[data-agent-account]")).toHaveLength(2);
        expect(view.get('[aria-label="Accounts"]').text()).not.toContain("Codex");
    });

    it("keeps every choice after a refusal, says nothing was made and offers Start again", async () => {
        const view = form();
        await flushPromises();
        await view.get("form").trigger("submit");

        posts[0].outcome.onRefused("The account reached its usage limit");
        posts[0].outcome.onFinish();
        await flushPromises();

        expect(view.get("[data-new-chat-refusal]").text()).toContain("Nothing was made.");
        expect(view.get("[data-new-chat-start]").text()).toBe("Start again");
    });

    it("keeps the same request key and body after a lost answer, so starting again finds the start", async () => {
        const view = form();
        await flushPromises();
        await view.get("form").trigger("submit");
        posts[0].outcome.onUncertain();
        posts[0].outcome.onFinish();
        await flushPromises();

        await view.get("form").trigger("submit");

        expect(posts[1].key).toBe(posts[0].key);
        expect(posts[1].body).toEqual(posts[0].body);
    });

    it("says no account is signed in and cannot start", async () => {
        signedIn = false;
        const view = form();
        await flushPromises();

        expect(view.get("[data-no-account] p").text()).toBe("No account is signed in");
        expect(view.get("[data-add-account]").classes()).toContain("border-border-2");
        expect(view.get("[data-new-chat-start]").attributes("disabled")).toBeDefined();
    });

    it("explains why the chat cannot start before the agent profile is installed", async () => {
        profileReady = false;
        const view = form();
        await flushPromises();

        expect(view.get("[data-profile-setup]").attributes("role")).toBe("status");
        expect(view.get("[data-new-chat-start]").attributes("disabled")).toBeDefined();
    });
});
