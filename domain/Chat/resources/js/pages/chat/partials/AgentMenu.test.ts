// @vitest-environment happy-dom
import { type VueWrapper, flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";
import type { ProjectLocationData } from "@library/CoreTypes";
import { chatAgent, chatAgentStatus } from "../../../testing/chatAgent";

type Outcome = {
    onAccepted: () => void;
    onRefused: (reason: string | null) => void;
    onFinish: () => void;
    onUncertain: () => void;
};
const posts: Array<{ url: string; body: Record<string, unknown>; key: string; outcome: Outcome }> = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({
        url: "/",
        props: {
            viewer: { id: "owner", type: "owner" },
            drivers: [
                { family: "claude-code", label: "Claude Code", models: ["opus", "sonnet"], efforts: ["low", "high"] },
            ],
        },
    }),
    router: { reload: () => undefined, on: () => () => undefined },
}));
vi.mock("@library/keyedPost", () => ({
    keyedPost: (url: string, body: Record<string, unknown>, key: string, outcome: Outcome) =>
        posts.push({ url, body, key, outcome }),
}));
vi.mock("@library/sessionStarts", () => ({
    changeAgentModel: { url: (agent: string) => `/agents/${agent}/model` },
    changeAgentEffort: { url: (agent: string) => `/agents/${agent}/effort` },
    setProjectAccess: { url: (agent: string) => `/agents/${agent}/project` },
    stopSession: { url: (agent: string) => `/agents/${agent}/stop` },
}));

const { default: AgentMenu } = await import("./AgentMenu.vue");

const STOP = { type: "stop", label: "End session" } as const;

function agentWith(facts: Partial<AgentOptionData> = {}): AgentOptionData {
    return chatAgent("agent-1", "Agent 1", {
        inboxId: "inbox-1",
        sessionId: "session-1",
        sessionDriver: "claude-code",
        sessionDriverLabel: "Claude Code",
        sessionModel: "opus",
        sessionEffort: "low",
        status: { ...chatAgentStatus("idle", "Idle"), actions: [STOP] },
        ...facts,
    });
}

async function openMenu(agent: AgentOptionData = agentWith()): Promise<VueWrapper> {
    const menu = mount(AgentMenu, {
        props: { agent },
        slots: { trigger: "<span>Agent 1</span>" },
        attachTo: document.body,
    });
    await menu.get("[data-agent-menu-trigger]").trigger("click");
    await flushPromises();

    return menu;
}

function accessRow(projectId: string, desired: "read_only" | "writable") {
    return {
        projectId,
        project: projectId,
        desired,
        effective: desired,
        status: "saved" as const,
        place: `import:${projectId}:direct`,
        failureReason: null,
    };
}

async function pressProjectButton(selector: string): Promise<void> {
    const button = document.body.querySelector<HTMLButtonElement>(selector);
    expect(button?.disabled).toBe(false);
    button?.click();
    await flushPromises();
}

describe("AgentMenu", () => {
    beforeEach(() => {
        posts.length = 0;
        document.body.innerHTML = "";
    });

    it("holds only the agent: its header, Model, Effort, Switch driver and End session, with no chat list", async () => {
        const menu = await openMenu();

        expect(menu.get("[data-agent-menu]").text()).toContain("Agent 1");
        expect(menu.get("[data-agent-driver-line]").text()).toBe("Claude Code · opus");
        expect(menu.find("[data-agent-model]").exists()).toBe(true);
        expect(menu.find("[data-agent-effort]").exists()).toBe(true);
        expect(menu.get("[data-switch-driver]").text()).toContain("Another driver or account");
        expect(menu.get("[data-end-session]").text()).toBe("End session");
        expect(menu.find('input[role="combobox"]').exists()).toBe(false);
        expect(menu.find("[data-new-chat]").exists()).toBe(false);
    });

    it("puts the focus on Model, moves with the arrows, and gives it back to the name on Escape", async () => {
        const menu = await openMenu();
        const model = menu.get("button[data-agent-model]").element;

        expect(document.activeElement).toBe(model);
        await menu.get("[data-agent-menu]").trigger("keydown", { key: "ArrowDown" });
        expect(document.activeElement).toBe(menu.get("button[data-agent-effort]").element);

        await menu.get("[data-agent-menu]").trigger("keydown", { key: "ArrowDown" });
        expect(document.activeElement).toBe(menu.get("[data-switch-driver]").element);

        await menu.get("[data-switch-driver]").trigger("keydown", { key: "Escape" });
        await flushPromises();
        expect(document.activeElement).toBe(menu.get("[data-agent-menu-trigger]").element);
    });

    it("sends one request for a changed model", async () => {
        const menu = await openMenu();

        await menu.get("button[data-agent-model]").trigger("click");
        const list = menu.get("button[data-agent-model]").attributes("aria-controls");
        await menu
            .findAll(`#${list} [role="option"]`)
            .find((option) => option.text() === "sonnet")!
            .trigger("click");

        expect(posts.map((post) => post.url)).toEqual(["/agents/agent-1/model"]);
    });

    it("offers End session disabled while no session runs, and Switch driver asks the chat", async () => {
        const idle = await openMenu(agentWith({ sessionId: null, status: chatAgentStatus("idle", "Idle") }));

        expect(idle.get("[data-end-session]").attributes("disabled")).toBeDefined();
        await idle.get("[data-switch-driver]").trigger("click");
        expect(idle.emitted("switchDriver")).toHaveLength(1);

        // The switch dialog takes the focus, so the closing menu leaves it there.
        await flushPromises();
        expect(document.activeElement).not.toBe(idle.get("[data-agent-menu-trigger]").element);
    });

    it("asks before ending: Cancel ends nothing, End session sends one end, and a refusal stays in the dialog", async () => {
        const menu = await openMenu();

        await menu.get("[data-end-session]").trigger("click");
        expect(menu.findComponent({ name: "StopConfirmation" }).exists()).toBe(true);
        await menu.findComponent({ name: "StopConfirmation" }).vm.$emit("close");
        await flushPromises();
        expect(menu.findComponent({ name: "StopConfirmation" }).exists()).toBe(false);
        expect(posts).toHaveLength(0);

        await menu.get("[data-agent-menu-trigger]").trigger("click");
        await flushPromises();
        await menu.get("[data-end-session]").trigger("click");
        await menu.findComponent({ name: "StopConfirmation" }).vm.$emit("confirm");
        expect(posts.map((post) => post.url)).toEqual(["/agents/agent-1/stop"]);

        posts[0].outcome.onRefused("The session already ended.");
        posts[0].outcome.onFinish();
        await flushPromises();
        expect(menu.findComponent({ name: "StopConfirmation" }).props("refusal")).toBe("The session already ended.");
    });
    it("saves one project with the revision shown when opened, leaves the others and retries a lost answer", async () => {
        const agent = agentWith({
            projectRevision: 4,
            projectAccess: [accessRow("atlas", "read_only"), accessRow("books", "writable")],
        });
        const menu = await openMenu(agent);
        await menu.get("[data-agent-project]").trigger("click");
        await menu.setProps({ agent: { ...agent, projectRevision: 5 } });

        menu.findAllComponents({ name: "SegmentedControl" })[1].vm.$emit("update:modelValue", "read_only");
        await flushPromises();
        await pressProjectButton("[data-agent-project-row='books'] [data-save-project-access]");

        expect(posts).toHaveLength(1);
        expect(posts[0].body).toEqual({
            seenRevision: 4,
            access: "read_only",
            project: "books",
            place: "import:books:direct",
        });
        posts[0].outcome.onUncertain();
        posts[0].outcome.onFinish();
        await flushPromises();
        await pressProjectButton("[data-agent-project-row='books'] [data-save-project-access]");

        expect(posts[1].body).toEqual(posts[0].body);
        expect(posts[1].key).toBe(posts[0].key);
    });

    it("keeps the draft and shows the conflict when a save is refused, and retries a failed project", async () => {
        const failed = {
            ...accessRow("camera", "writable"),
            effective: "off" as const,
            status: "failed" as const,
            failureReason: "gone",
        };
        const agent = agentWith({ projectRevision: 4, projectAccess: [accessRow("atlas", "read_only"), failed] });
        const menu = await openMenu(agent);
        await menu.get("[data-agent-project]").trigger("click");

        menu.findAllComponents({ name: "SegmentedControl" })[0].vm.$emit("update:modelValue", "off");
        await flushPromises();
        await pressProjectButton("[data-agent-project-row='atlas'] [data-save-project-access]");
        expect(posts[0].body).toEqual({ seenRevision: 4, access: "off", project: "atlas" });
        posts[0].outcome.onRefused("The project access of Agent 1 changed since you looked.");
        posts[0].outcome.onFinish();
        await flushPromises();

        expect(document.body.querySelector("[data-agent-project-row='atlas'] [role='alert']")).not.toBeNull();
        expect(
            document.body.querySelector("[data-agent-project-row='atlas'] [data-save-project-access]"),
        ).not.toBeNull();
        expect(document.body.querySelector("[data-access-status='failed']")).not.toBeNull();

        await pressProjectButton("[data-retry-project-access]");
        expect(posts[1].body).toEqual({
            seenRevision: 4,
            access: "writable",
            project: "camera",
            place: "import:camera:direct",
        });
    });

    it("adds a project read only with the place chosen", async () => {
        const agent = agentWith({ projectRevision: 4 });
        const menu = await openMenu(agent);
        await menu.get("[data-agent-project]").trigger("click");
        const place: ProjectLocationData = {
            sourceType: "import",
            sourceId: "shop",
            label: "Shop",
            environment: "Main",
            machine: "This journal",
            isReady: true,
            hasWorktree: true,
            modes: ["direct", "worktree"],
            refusal: null,
            worktreeRefusal: null,
            containerRefusal: null,
        };
        menu.findComponent({ name: "ProjectPicker" }).vm.$emit("update:location", place);
        await flushPromises();

        await pressProjectButton("[data-add-project-access]");
        expect(posts[0].body).toEqual({ seenRevision: 4, access: "read_only", place: "import:shop:worktree" });
    });
});
