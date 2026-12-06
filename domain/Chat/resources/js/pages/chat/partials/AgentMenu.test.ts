// @vitest-environment happy-dom
import { type VueWrapper, flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import type { SubmittedForm } from "@shared/testing/inertiaForms";
import { chatAgent, chatAgentStatus } from "../../../testing/chatAgent";

type VisitOptions = { onError: (errors: Record<string, string>) => void; onFinish: () => void };
const visits: Array<{ url: string; options: VisitOptions }> = [];
const posts: Array<{ url: string; data: unknown }> = [];
const submitted: SubmittedForm[] = [];

const pageProps: Record<string, unknown> = reactive({
    viewer: { id: "owner", type: "owner" },
    drivers: [],
    chat: { selectedInboxId: "inbox-1" },
});

vi.mock("@inertiajs/vue3", async () => {
    const { standInForm, standInHttp } = await import("@shared/testing/inertiaForms");

    return {
        useForm: standInForm(submitted),
        useHttp: standInHttp(),
        usePage: () => ({ url: "/", props: pageProps }),
        router: {
            reload: () => undefined,
            on: () => () => undefined,
            visit: (route: { url: string }, options: VisitOptions) => visits.push({ url: route.url, options }),
            post: (url: string, data: unknown) => posts.push({ url, data }),
        },
    };
});
const projectReads: Array<{ input: unknown; answer: (reply: unknown) => void }> = [];

vi.mock("@shared/loaders", () => ({
    chatAgentProjects: { key: "chat.agent-projects", replyKey: "load_chat_agent_projects" },
    LoaderCancelled: class LoaderCancelled extends Error {},
    load: (_loader: unknown, input: unknown) =>
        new Promise((answer) => projectReads.push({ input, answer })),
}));
vi.mock("@shared/sessionStarts", () => ({
    stopAgent: (agent: string) => ({ url: `/agents/${agent}/stop` }),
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

const REMOVAL = { inboxId: "inbox-1", agentIds: ["agent-1"] };

async function openMenu(
    agent: AgentOptionData = agentWith(),
    removal: typeof REMOVAL | null = null,
): Promise<VueWrapper> {
    const menu = mount(AgentMenu, {
        props: { agent, removal },
        slots: { trigger: "<span>Agent 1</span>" },
        attachTo: document.body,
    });
    await menu.get("[data-agent-menu-trigger]").trigger("click");
    await flushPromises();

    return menu;
}

describe("AgentMenu", () => {
    beforeEach(() => {
    submitted.length = 0;
        visits.length = 0;
        posts.length = 0;
        projectReads.length = 0;
        document.body.innerHTML = "";
    });

    it("holds only the agent: its header and clock, Switch driver and End session, with no chat list", async () => {
        const menu = await openMenu();

        expect(menu.get("[data-agent-menu]").text()).toContain("Agent 1");
        expect(menu.get("[data-agent-driver-line]").text()).toBe("Claude Code · opus");
        expect(menu.get("[data-switch-driver]").text()).toContain("Change provider or account");
        expect(menu.get("[data-tool-log-button]").attributes("aria-label")).toBe("Recent activity");
        expect(menu.find("[data-open-tool-log]").exists()).toBe(false);
        expect(menu.get("[data-end-session]").text()).toBe("End session");
        expect(menu.find('input[role="combobox"]').exists()).toBe(false);
        expect(menu.find("[data-new-chat]").exists()).toBe(false);
    });

    it("puts the focus on Switch driver, moves with the arrows, and gives it back to the name on Escape", async () => {
        const menu = await openMenu();

        expect(document.activeElement).toBe(menu.get("[data-switch-driver]").element);
        await menu.get("[data-agent-menu]").trigger("keydown", { key: "ArrowDown" });
        expect(document.activeElement).toBe(menu.get("[data-end-session]").element);

        await menu.get("[data-end-session]").trigger("keydown", { key: "Escape" });
        await flushPromises();
        expect(document.activeElement).toBe(menu.get("[data-agent-menu-trigger]").element);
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

    it("offers the owner Remove chat only once the session stopped, and it asks before removing", async () => {
        const running = await openMenu(agentWith(), REMOVAL);
        expect(running.find("[data-remove-chat]").exists()).toBe(false);
        expect(running.find("[data-end-session]").exists()).toBe(true);
        running.unmount();

        const stopped = await openMenu(agentWith({ sessionId: null, status: chatAgentStatus("idle", "Idle") }), REMOVAL);
        expect(stopped.find("[data-end-session]").exists()).toBe(false);
        await stopped.get("[data-remove-chat]").trigger("click");
        await flushPromises();

        expect(stopped.findComponent({ name: "RemoveChatDialog" }).props()).toEqual(REMOVAL);
        expect(visits).toHaveLength(0);
    });

    it("offers no Remove chat to anyone the chat gives no removal", async () => {
        const stopped = await openMenu(agentWith({ sessionId: null, status: chatAgentStatus("idle", "Idle") }));

        expect(stopped.find("[data-remove-chat]").exists()).toBe(false);
        expect(stopped.get("[data-end-session]").attributes("disabled")).toBeDefined();
    });

    it("visits the agent's recent activity page from the clock, and the chat again while it is shown", async () => {
        const menu = await openMenu();
        const clock = () => menu.get("[data-tool-log-button]");

        expect(clock().attributes("aria-pressed")).toBe("false");
        await clock().trigger("click");
        expect(visits.at(-1)?.url).toBe("/chats/inbox-1/agents/agent-1/activity");
        expect(menu.find("[data-agent-menu]").exists()).toBe(false);

        pageProps.panel = { key: "activity", agentId: "agent-1" };
        await menu.get("[data-agent-menu-trigger]").trigger("click");
        await flushPromises();
        expect(clock().attributes("aria-pressed")).toBe("true");
        await clock().trigger("click");
        expect(visits.at(-1)?.url).toBe("/chats/inbox-1");
        delete pageProps.panel;
    });

    it("asks before ending: Cancel ends nothing, End session sends one end, and a refusal stays in the dialog", async () => {
        const menu = await openMenu();

        await menu.get("[data-end-session]").trigger("click");
        expect(menu.findComponent({ name: "StopConfirmation" }).exists()).toBe(true);
        await menu.findComponent({ name: "StopConfirmation" }).vm.$emit("close");
        await flushPromises();
        expect(menu.findComponent({ name: "StopConfirmation" }).exists()).toBe(false);
        expect(submitted).toHaveLength(0);

        await menu.get("[data-agent-menu-trigger]").trigger("click");
        await flushPromises();
        await menu.get("[data-end-session]").trigger("click");
        await menu.findComponent({ name: "StopConfirmation" }).vm.$emit("confirm");
        expect(submitted.map((form) => form.url)).toEqual(["/agents/agent-1/stop"]);

        submitted[0].options.onError?.({ agent: "The session already ended." });
        submitted[0].options.onFinish?.();
        await flushPromises();
        expect(menu.findComponent({ name: "StopConfirmation" }).props("refusal")).toBe("The session already ended.");
    });

    it("lets the owner switch the agent's dispatch rights, with its driver's own off while journal dispatch is off", async () => {
        const menu = await openMenu(agentWith({ canEditDispatch: true, canDispatch: true, canDispatchNative: false }));

        await menu.get("[data-dispatch-journal]").trigger("click");

        expect(submitted.map(({ url, data }) => ({ url, data }))).toEqual([
            { url: "/chat/agents/dispatch", data: { agentId: "agent-1", setting: "journal", isEnabled: false } },
        ]);
        await menu.setProps({ agent: agentWith({ canEditDispatch: true, canDispatch: false, canDispatchNative: false }) });
        expect(menu.get("[data-dispatch-native]").attributes("disabled")).toBeDefined();
    });

    it("shows no dispatch switches to anyone but the owner", async () => {
        const menu = await openMenu(agentWith({ canEditDispatch: false }));

        expect(menu.find("[data-dispatch-settings]").exists()).toBe(false);
    });

    it("shows each dispatch right as a switch, not a tick", async () => {
        const menu = await openMenu(agentWith({ canEditDispatch: true, canDispatch: true, canDispatchNative: false }));

        expect(menu.get("[data-dispatch-journal]").find("[data-switch-mark]").exists()).toBe(true);
        expect(menu.get("[data-dispatch-native]").find("[data-switch-mark]").exists()).toBe(true);
    });

    it("reads the agent's projects through their loader and keeps the same dialog while they load", async () => {
        const menu = await openMenu(agentWith({ canEditProjects: true }));

        await menu.get("[data-agent-projects-menu]").trigger("click");
        await flushPromises();
        const loading = document.body.querySelector("[data-agent-projects]");

        expect(projectReads.map((read) => read.input)).toEqual([{ agentId: "agent-1" }]);
        projectReads[0]?.answer({
            status: "ok",
            value: { agentId: "agent-1", revision: 3, assigned: [], choices: [], isTerminal: true, terminalPath: "/work", terminalHost: "Host" },
        });
        await flushPromises();

        expect(document.body.querySelector("[data-agent-projects]")).toBe(loading);
        expect(loading?.textContent).toContain("/work");
        menu.unmount();
    });
});
