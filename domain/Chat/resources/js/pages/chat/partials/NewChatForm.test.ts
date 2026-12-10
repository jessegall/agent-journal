// @vitest-environment happy-dom
import { projectConnection } from "@components/projects/projectConnection.fixture";
import type { ListPageItemData } from "@shared/CoreTypes";
import Select from "@components/form/Select.vue";
import AddProjectDialog from "@components/projects/AddProjectDialog.vue";
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shallowRef } from "vue";
import type { ProjectsPageLayout } from "@shared/CoreTypes";
import NewChatAccountSetup from "./NewChatAccountSetup.vue";

function itemOf(key: string, label: string): ListPageItemData {
    return { key, label, line: "/projects/" + key, href: null, icon: "connections", mark: null, markLabel: null };
}

type Outcome = {
    onAccepted: (flash: Record<string, unknown>) => void;
    onRefused: (reason: string | null) => void;
    onUncertain: () => void;
    onFinish: () => void;
};

const posts: Array<{ url: string; body: Record<string, unknown>; outcome: Outcome }> = [];
let signedIn = true;
let profileReady = true;
const visits: string[] = [];
const projectDialogProps = shallowRef<Partial<Pick<ProjectsPageLayout, "exportItems" | "githubAccount">>>({});
const reloads: Array<{
    only: string[];
    onSuccess: () => void;
    onFinish: () => void;
    onNetworkError: () => unknown;
}> = [];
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
        replaceProp: () => undefined,
        on: () => () => undefined,
    },
    useHttp: () => ({ processing: false }),
    usePage: () => ({
        url: "/",
        get props() {
            return {
                viewer: { type: "owner", id: "user-dialog" },
                installation: { name: "Journal", version: "6", host: "journal.example.com", isHosted: true, isDevelopment: false, projectConnection },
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
                ...projectDialogProps.value,
            };
        },
    }),
}));
vi.mock("@shared/keyedPost", () => ({
    useKeyedForm: () => {
        const uncertain = shallowRef<(typeof posts)[number]>();
        const form = { processing: false, errors: {} };
        return {
            form,
            uncertain,
            checkingReceipt: shallowRef(false),
            send: (url: string, body: Record<string, unknown>, outcome: Outcome) => {
                const post = {
                    url, body, outcome: {
                        ...outcome,
                        onUncertain: () => {
                            uncertain.value = post;
                            outcome.onUncertain();
                        },
                        onFinish: () => outcome.onFinish?.(),
                    },
                };
                posts.push(post);
            },
            retry: () => {
                if (uncertain.value !== undefined) posts.push(uncertain.value);
            },
        };
    },
}));
vi.mock("@generated/routes/chat", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@generated/routes/chat")>()),
    startAgent: { url: () => "/agents/start" },
}));

vi.mock("@shared/sessionStarts", () => ({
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
            chatName: "Chat 4",
            profiles: [{ key: "agent", label: "Main agent", description: "Talks with you." }],
            defaultProfileKey: "agent",
            startProjectId: null,
            projectChoices: [
                { id: "project-one", label: "Library", isReady: true, allowsWorktrees: true, item: itemOf("project-one", "Library") },
                { id: "project-two", label: "Manual", isReady: true, allowsWorktrees: true, item: itemOf("project-two", "Manual") },
                { id: "project-waiting", label: "Archive", isReady: false, allowsWorktrees: false, item: itemOf("project-waiting", "Archive") },
            ],
        },
    });
}

type SelectProps = { placeholder?: string; options: readonly { value: string; label: string }[] };

/** The form's project dropdown, told apart from its profile dropdown by its data attribute. */
function projectSelect(view: ReturnType<typeof mount>) {
    const found = view.findAllComponents(Select).find((select) => (select.props() as SelectProps).placeholder === "No project");

    if (found === undefined) {
        throw new Error("The form shows no project dropdown.");
    }

    return found;
}

describe("the New chat form", () => {
    beforeEach(() => {
        posts.length = 0;
        reloads.length = 0;
        projectDialogProps.value = {};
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
            "Chat 4",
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
            title: "Fix the queue",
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

    it("picks one project from the dropdown and starts the agent in it", async () => {
        const view = form();
        projectSelect(view).vm.$emit("update:modelValue", "project-two");
        await flushPromises();
        await view.get("form").trigger("submit");

        expect(posts[0].body).toMatchObject({
            mainProjectId: "project-two",
            projects: [{ projectId: "project-two", mode: "direct" }],
        });
    });

    it("selects the project linked by the dialog once that project is ready", async () => {
        const view = form();
        await view.setProps({ projectChoices: [] });

        expect(view.find("[data-new-chat-project]").exists()).toBe(false);
        await view.get("[data-create-project]").trigger("click");
        await flushPromises();
        expect(document.body.querySelector("[data-add-project-dialog]")).not.toBeNull();
        expect(reloads).toHaveLength(0);

        projectDialogProps.value = { exportItems: [] };

        view.getComponent(AddProjectDialog).vm.$emit("linked", "new-export");
        projectDialogProps.value = {
            ...projectDialogProps.value,
            exportItems: [
                {
                    id: "new-export",
                    name: "New folder",
                    machinePath: "/tmp/new-folder",
                    projectId: "project-new",
                    status: null,
                    diagnostic: null,
                    isBound: true,
                },
            ],
        };
        await view.setProps({
            projectChoices: [
                { id: "project-other", label: "Other folder", isReady: true, allowsWorktrees: false, item: itemOf("project-other", "Other folder") },
                { id: "project-new", label: "New folder", isReady: true, allowsWorktrees: false, item: itemOf("project-new", "New folder") },
            ],
        });
        await view.get("form").trigger("submit");
        expect(posts[0].body.mainProjectId).toBe("project-new");
    });

    it("reads only the account when the repository way is entered, and offers a retry when that read is lost", async () => {
        const view = form();
        await view.setProps({ projectChoices: [] });
        await view.get("[data-create-project]").trigger("click");
        await flushPromises();
        (document.body.querySelector('[data-way="repository"]') as HTMLElement).click();
        await flushPromises();

        expect(reloads.map((reload) => reload.only)).toEqual([["githubAccount"]]);
        expect(document.body.querySelector("[data-panel-loading]")).not.toBeNull();

        reloads[0].onNetworkError();
        await flushPromises();
        expect(document.body.querySelector("[data-panel-failed]")).not.toBeNull();

        (document.body.querySelector("[data-panel-retry]") as HTMLElement).click();
        await flushPromises();
        expect(reloads.map((reload) => reload.only)).toEqual([["githubAccount"], ["githubAccount"]]);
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

    it("keeps the same body after a lost answer, so starting again finds the start", async () => {
        const view = form();
        await flushPromises();
        await view.get("form").trigger("submit");
        posts[0].outcome.onUncertain();
        posts[0].outcome.onFinish();
        await flushPromises();

        await view.get("form").trigger("submit");

        expect(posts[1].body).toEqual(posts[0].body);
    });

    it("offers to add an account in the account picker's look, reading its form only then, and cannot start", async () => {
        signedIn = false;
        const view = form();
        await flushPromises();

        await view.get("[data-add-account]").trigger("click");

        expect(reloads.at(-1)?.only).toEqual(["addAccountForm"]);
        expect(view.get("[data-new-chat-start]").attributes("disabled")).toBeDefined();
    });

    it("selects the account just added instead of the default account", async () => {
        const view = form();

        view.getComponent(NewChatAccountSetup).vm.$emit("added", "acc-2");
        await flushPromises();
        await view.get("form").trigger("submit");

        expect(posts[0].body.accountId).toBe("acc-2");
    });

    it("cannot start before the agent profile is installed, and says why on Start", async () => {
        profileReady = false;
        const view = form();
        await flushPromises();

        expect(view.get("[data-new-chat-start]").attributes("disabled")).toBeDefined();
        expect(view.get("[data-new-chat-start]").attributes("title")).toBeDefined();
    });
});
