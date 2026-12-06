// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import type { VueWrapper } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { reactive } from "vue";
import type { AgentOptionData, AgentStatusData } from "@generated/types/chat";
import { declaredStyles } from "@shared/testing/driverStyles";

const posted: { url: string; body: Record<string, unknown> }[] = [];

const shownPage = reactive<{ component: string; props: Record<string, unknown> }>({
    component: "Home",
    props: {},
});

function accountsOf(family: string) {
    return {
        driver: family,
        accounts: [
            {
                id: `${family}-work`,
                label: "Work account",
                unavailableReason: null,
                unavailableSentence: null,
                expiresAt: null,
                signInRevision: 4,
                isDefault: true,
            },
            {
                id: `${family}-old`,
                label: "Old account",
                unavailableReason: "needs-sign-in",
                unavailableSentence: "its account needs to sign in again",
                expiresAt: null,
                signInRevision: 1,
                isDefault: false,
            },
        ],
        defaultModel: family === "codex" ? "gpt-6.2-sol" : "opus",
        preferredDriver: null,
    };
}

vi.mock("@inertiajs/vue3", () => ({
    Link: { template: "<a><slot /></a>" },
    usePage: () => shownPage,
    useForm: () => {
        let body = () => ({});
        const form = {
            processing: false,
            errors: {},
            clearErrors: () => form,
            transform: (fields: () => Record<string, unknown>) => {
                body = fields;
                return form;
            },
            submit: ({ url }: { url: string }) => posted.push({ url, body: body() }),
        };

        return form;
    },
    router: {
        reload: () => undefined,
        on: () => () => undefined,
    },
}));
vi.mock("@components/dialog/Dialog.vue", () => ({
    default: { template: '<div><slot /><slot name="footer" /></div>' },
}));
vi.mock("@shared/sessionStarts", () => ({
    accountsPage: { url: () => "/accounts" },
    switchAgent: { url: (agent: string) => `/agents/${agent}/switch` },
}));

const { default: SessionForm } = await import("./SessionForm.vue");

// An agent's status in its whole shape, as the chat sends it: idle and confirmed unless the test says otherwise.
function statusOf(facts: Partial<AgentStatusData> = {}): AgentStatusData {
    return {
        sessionStatus: "idle",
        isStartRefused: false,
        label: "Idle",
        reason: null,
        remedy: null,
        operation: null,
        commandOutcome: null,
        observationAgeSeconds: null,
        actions: [],
        isProcessConfirmed: true,
        ...facts,
    };
}

function agentOn(facts: Partial<AgentOptionData> = {}): AgentOptionData {
    return {
        id: "agent-1",
        name: "Agent 1",
        profileKey: "agent",
        isRetired: false,
        sessionId: "session-1",
        sessionGeneration: 2,
        hasTerminal: false,
        switchId: null,
        switchStage: null,
        switchStageLabel: null,
        isSwitchOver: true,
        conversations: [{ id: "conversation-1", driver: "claude-code", startedAt: "2026-11-28T08:00:00Z" }],
        sessionDriver: "claude-code",
        sessionDriverLabel: "Claude Code",
        sessionModel: "opus",
        status: statusOf(),
        ...facts,
    } as unknown as AgentOptionData;
}

function switchButton(form: VueWrapper) {
    return form.get("[data-switch]");
}

async function chooseModel(form: VueWrapper, label: string) {
    await form.get("[data-model] button, button[data-model]").trigger("click");
    await form
        .findAll('[role="option"]')
        .find((option) => option.text().startsWith(label))!
        .trigger("click");
}

async function chooseAccount(form: VueWrapper, label: string) {
    await form.get("[data-account] button, button[data-account]").trigger("click");
    await form
        .findAll('[role="option"]')
        .find((option) => option.text().startsWith(label))!
        .trigger("click");
    await flushPromises();
}

beforeEach(() => {
    posted.length = 0;
    window.sessionStorage.clear();
    shownPage.props = {
        viewer: { id: "user-1" },
        drivers: declaredStyles,
        startAccounts: [accountsOf("claude-code"), accountsOf("codex")],
    };
});

describe("the Switch driver dialog", () => {
    it("says what runs the agent now, and keeps Switch off until something differs", async () => {
        const form = mount(SessionForm, { props: { agent: agentOn() } });
        await flushPromises();

        expect(form.get("[data-now]").text()).toContain("Claude Code · opus");
        expect(switchButton(form).attributes("disabled")).toBeDefined();
        expect(form.find("[data-no-account]").exists()).toBe(false);
        expect(form.find(`[aria-label="Driver"]`).exists()).toBe(false);
    });

    it("offers every driver's accounts, each named with its driver, and never the driver itself", async () => {
        const form = mount(SessionForm, { props: { agent: agentOn() } });
        await flushPromises();
        await form.get("[data-account] button, button[data-account]").trigger("click");

        const labels = form.findAll('[role="option"]').map((option) => option.text());

        expect(labels).toContain("Work account · Claude Code");
        expect(labels).toContain("Work account · Codex");
        expect(form.text()).not.toContain("one line marks the switch");
    });

    it("keeps the session and conversation for the same driver, its next turn on the new model", async () => {
        const form = mount(SessionForm, { props: { agent: agentOn() } });
        await flushPromises();

        await chooseModel(form, "sonnet");
        expect(form.find("[data-same-driver]").exists()).toBe(true);
        expect(switchButton(form).text()).toBe("Switch");
        await switchButton(form).trigger("click");

        expect(posted.at(-1)).toMatchObject({
            url: "/agents/agent-1/switch",
            body: { driver: "claude-code", model: "sonnet", accountId: "claude-code-work" },
        });
    });

    it("starts a new session on the chosen account's driver, on that driver's default model", async () => {
        const form = mount(SessionForm, { props: { agent: agentOn() } });
        await flushPromises();

        await chooseAccount(form, "Work account · Codex");
        expect(switchButton(form).text()).toBe("Switch to Codex");
        await switchButton(form).trigger("click");

        expect(form.find("[data-same-driver]").exists()).toBe(false);
        expect(posted.at(-1)?.body).toMatchObject({ driver: "codex", model: "gpt-6.2-sol", accountId: "codex-work" });
    });

    it("says only that an agent with no session is idle", async () => {
        const stopped = agentOn({ sessionId: null, status: statusOf({ sessionStatus: "stopped", label: "Stopped" }) });
        const form = mount(SessionForm, { props: { agent: stopped } });
        await flushPromises();

        expect(form.get("[data-no-session]").text()).toBe("Agent 1 is idle.");
        await chooseAccount(form, "Work account · Codex");
        await switchButton(form).trigger("click");

        expect(posted.at(-1)?.body).toMatchObject({ driver: "codex", model: "gpt-6.2-sol" });
    });
});
