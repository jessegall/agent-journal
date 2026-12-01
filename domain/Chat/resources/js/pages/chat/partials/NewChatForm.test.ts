// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

type Outcome = {
    onAccepted: (flash: Record<string, unknown>) => void;
    onRefused: (reason: string | null) => void;
    onUncertain: () => void;
    onFinish: () => void;
};

const posts: Array<{ url: string; body: Record<string, unknown>; key: string; outcome: Outcome }> = [];
let signedIn = true;
let profileReady = true;
let machineHost = false;
const visits: string[] = [];

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
    router: { visit: (url: string) => visits.push(url), reload: () => undefined, on: () => () => undefined },
    usePage: () => ({
        url: "/",
        get props() {
            return {
                viewer: { id: "user-dialog" },
                installation: { name: "Journal", version: "6", canRunOnMachine: machineHost },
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
                              accounts: signedIn
                                  ? [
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
                                    ]
                                  : [],
                          },
                      ]
                    : [],
            };
        },
    }),
}));
vi.mock("@library/keyedPost", () => ({
    keyedPost: (url: string, body: Record<string, unknown>, key: string, outcome: Outcome) =>
        posts.push({ url, body, key, outcome }),
}));
vi.mock("@library/sessionStarts", () => ({
    startNewAgent: { url: () => "/agents/main" },
    accountsPage: { url: () => "/accounts" },
    projectsPage: () => ({ url: "/connections/projects", method: "get" }),
}));
// The start locations: the journal's own environment with a Git source, a linked folder without one, and an offline one.
vi.mock("@library/useStartLocations", async () => {
    const { ref } = await import("vue");
    const row = (sourceType: string, sourceId: string, label: string, extra: Record<string, unknown>) => ({
        sourceType,
        sourceId,
        label,
        environment: "Main",
        machine: "This journal",
        isReady: true,
        hasWorktree: false,
        modes: ["direct"],
        refusal: null,
        worktreeRefusal: "Not a Git folder.",
        containerRefusal: null,
        ...extra,
    });
    const locations = ref([
        row("installation", "env-1", "Journal", {
            hasWorktree: true,
            modes: ["direct", "worktree"],
            worktreeRefusal: null,
        }),
        row("binding", "binding-1", "Shop", { machine: "Owner laptop" }),
        row("binding", "binding-2", "Shop", {
            machine: "Work laptop",
            isReady: false,
            refusal: "Its machine is offline.",
        }),
    ]);

    return {
        useStartLocations: () => ({
            locations,
            nextCursor: ref(null),
            scratchFolderDescription: ref("The agent keeps an empty folder of its own for its files."),
            isLoading: ref(false),
            search: ref(""),
            find: () => undefined,
            showMore: () => undefined,
        }),
    };
});
const { default: NewChatForm } = await import("./NewChatForm.vue");

function formText(view: ReturnType<typeof form>): string {
    return view.get("[data-agent-card]").text();
}

function form() {
    return mount(NewChatForm, { props: { agentName: "Agent 4" } });
}

/** Opens the Project list and chooses the row at the index. */
async function pickProject(view: ReturnType<typeof form>, index: number) {
    await view.get("[data-project-combobox]").trigger("click");
    await flushPromises();
    await view.findAll("[data-project-row]")[index].trigger("click");
    await flushPromises();
}

/** Chooses the project row at the index and how the agent works in its files, allowing writes in the project files. */
async function chooseProject(view: ReturnType<typeof form>, index: number, mode: "direct" | "worktree") {
    await pickProject(view, index);
    await view.get(`[data-files-choice] [data-segment="${mode}"]`).trigger("click");

    if (mode === "direct") {
        await view.get('[data-allow-writes] [role="switch"]').trigger("click");
    }
}

describe("the New chat form", () => {
    beforeEach(() => {
        posts.length = 0;
        signedIn = true;
        profileReady = true;
        machineHost = false;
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
        await chooseProject(view, 0, "worktree");
        await view.get("[data-new-chat-title] input, input[data-new-chat-title]").setValue("Fix the queue");
        expect(view.find("[data-new-chat-message]").exists()).toBe(false);
        expect(view.get("[data-new-chat-start]").text()).toBe("Start");

        await view.get("[data-new-chat-start]").trigger("click");
        posts[0].outcome.onFinish();

        expect(posts[0].body).toMatchObject({
            driver: "claude-code",
            model: "sonnet",
            effort: "medium",
            accountId: "acc-1",
            accountRevision: 3,
            title: "Fix the queue",
            sourceType: "installation",
            sourceId: "env-1",
            workspaceMode: "worktree",
        });
        expect(posts[0].body).not.toHaveProperty("firstMessage");
    });

    it("starts on another account with that account's own model and effort once it is chosen", async () => {
        const view = form();
        await flushPromises();
        await view.get("[data-agent-card]").trigger("click");
        await flushPromises();
        await view.get('[data-agent-account="acc-2"]').trigger("click");
        await chooseProject(view, 0, "worktree");

        await view.get("[data-new-chat-start]").trigger("click");

        expect(view.find("[data-agent-default]").exists()).toBe(false);
        expect(posts[0].body).toMatchObject({ accountId: "acc-2", accountRevision: 1, model: "opus", effort: "low" });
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

    it("starts without a project and leaves all workspace fields out of the request", async () => {
        localStorage.setItem(
            "journal.new-chat-place.user-dialog",
            JSON.stringify({ sourceType: "installation", sourceId: "env-1" }),
        );
        const view = form();
        await flushPromises();

        expect(view.get("[data-project-combobox]").text()).toBe("No project");
        expect(view.get("[data-empty-folder]").text()).toContain("an empty folder of its own");
        expect(view.findAll("[data-new-chat-row]").map((row) => row.attributes("data-new-chat-row"))).toEqual([
            "name",
            "agent",
            "project",
        ]);

        await view.get("[data-new-chat-start]").trigger("click");
        expect(posts[0].body).not.toHaveProperty("sourceType");
        expect(posts[0].body).not.toHaveProperty("sourceId");
        expect(posts[0].body).not.toHaveProperty("workspaceMode");
    });

    it("starts on the machine itself in no project once a machine host serves and the switch is on", async () => {
        machineHost = true;
        const view = form();
        await flushPromises();

        await view.get('[data-new-chat-machine]').trigger("click");
        await flushPromises();
        expect(view.find('[data-new-chat-row="project"]').exists()).toBe(false);

        expect(view.get("[data-agent-runs-as]").text()).toContain("this machine's own login");

        await view.get("[data-new-chat-start]").trigger("click");
        expect(posts[0].body).toMatchObject({ place: "machine", accountId: null, accountRevision: null });
        expect(posts[0].body).not.toHaveProperty("sourceType");
    });

    it("offers every driver on the machine, one with no signed-in account too, and starts it with no account", async () => {
        machineHost = true;
        const view = form();
        await flushPromises();

        await view.get("[data-new-chat-machine]").trigger("click");
        await flushPromises();
        await view.get("[data-agent-card]").trigger("click");
        await flushPromises();
        await view.get('[data-agent-driver="codex"]').trigger("click");
        await flushPromises();
        await view.get("[data-new-chat-start]").trigger("click");

        expect(posts[0].body).toMatchObject({ place: "machine", driver: "codex", model: "gpt", accountId: null });
    });

    it("says a linked folder's agent runs on that folder's machine, not in a container", async () => {
        machineHost = true;
        const view = form();
        await flushPromises();
        await pickProject(view, 1);

        expect(view.get('[data-new-chat-row="machine"]').text()).toContain("It runs on Owner laptop");
    });

    it("offers no machine switch while no machine host serves", async () => {
        const view = form();
        await flushPromises();

        expect(view.find("[data-new-chat-machine]").exists()).toBe(false);
    });

    it("offers No project first and removes Files when the project is cleared", async () => {
        const view = form();
        await flushPromises();
        await pickProject(view, 1);
        expect(view.get("[data-project-combobox]").text()).toContain("Owner laptop");
        expect(view.find('[data-new-chat-row="files"]').exists()).toBe(true);

        await view.get("[data-project-combobox]").trigger("click");
        await flushPromises();
        expect(view.get("[data-project-rows]").findAll('[role="option"]')[0].text()).toContain("No project");
        await view.get("[data-project-none]").trigger("click");

        expect(view.find('[data-new-chat-row="files"]').exists()).toBe(false);
        expect(view.get("[data-new-chat-start]").attributes("disabled")).toBeUndefined();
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
        await chooseProject(view, 1, "direct");
        await view.get("[data-new-chat-start]").trigger("click");

        posts[0].outcome.onRefused("The account reached its usage limit");
        posts[0].outcome.onFinish();
        await flushPromises();

        expect(view.get("[data-new-chat-refusal]").text()).toContain("Nothing was made.");
        expect(view.get("[data-new-chat-start]").text()).toBe("Start again");
    });

    it("starts read only on the project's own files unless writes are allowed", async () => {
        const view = form();
        await flushPromises();
        await pickProject(view, 1);

        expect(view.get('[data-files-choice] [data-segment="direct"]').attributes("aria-checked")).toBe("true");
        expect(view.get("[data-new-chat-start]").attributes("disabled")).toBeUndefined();
        await view.get("[data-new-chat-start]").trigger("click");
        posts[0].outcome.onRefused("A test refusal");
        posts[0].outcome.onFinish();
        await flushPromises();
        await view.get('[data-allow-writes] [role="switch"]').trigger("click");
        await view.get("[data-new-chat-start]").trigger("click");

        expect(posts.map((post) => post.body.access)).toEqual(["read_only", "writable"]);
    });

    it("applies the project's own files default again when the project changes, with Allow writes off", async () => {
        const view = form();
        await flushPromises();
        await chooseProject(view, 1, "direct");

        await pickProject(view, 2);
        await pickProject(view, 0);

        expect(view.get('[data-files-choice] [data-segment="worktree"]').attributes("aria-checked")).toBe("true");
        await view.get('[data-files-choice] [data-segment="direct"]').trigger("click");
        expect(view.get('[data-allow-writes] [role="switch"]').attributes("aria-checked")).toBe("false");
    });

    it("keeps the same request key and body after a lost answer, so starting again finds the start", async () => {
        const view = form();
        await flushPromises();
        await chooseProject(view, 0, "worktree");
        await view.get("[data-new-chat-start]").trigger("click");
        posts[0].outcome.onUncertain();
        posts[0].outcome.onFinish();
        await flushPromises();

        await view.get("[data-new-chat-start]").trigger("click");

        expect(posts[1].key).toBe(posts[0].key);
        expect(posts[1].body).toEqual(posts[0].body);
    });

    it("says no account is signed in and cannot start", async () => {
        signedIn = false;
        const view = form();
        await flushPromises();

        expect(view.find("[data-no-account]").exists()).toBe(true);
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
