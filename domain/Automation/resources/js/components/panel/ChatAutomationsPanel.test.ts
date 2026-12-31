// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type {
    AutomationDraftData,
    AutomationExampleData,
    AutomationListItemData,
    ChatAutomationData,
    ChatAutomationsData,
    ChatAutomationTriggerData,
    ChatDraftsData,
} from "@generated/types/automation";
import type { ChatPanelData } from "@generated/types/chat";

const choose = vi.fn();
const post = vi.fn();
const readHistory = vi.fn();
const visit = vi.fn();

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    router: { post, visit },
    useHttp: () => ({ get: readHistory, cancel: vi.fn() }),
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose, linkOf: () => undefined }) }));

const { default: ChatAutomationsPanel } = await import("./ChatAutomationsPanel.vue");
const { openAutomationId } = await import("../../openAutomation");

const PANEL = {
    key: "automations",
    emptyNotice: { icon: "bolt", title: "No automations", text: "Let the journal send a message." },
    endedNotice: null,
} as unknown as ChatPanelData;

const TIME: ChatAutomationTriggerData = {
    type: "time",
    localTime: null,
    repeat: null,
    timezone: null,
    phrase: null,
    actorId: null,
    line: null,
    eventKey: null,
    subject: null,
    command: null,
    target: null,
    everyMinutes: 0,
    interval: null,
    condition: {},
    hasDefaultName: false,
    explanation: "",
    shownCommand: "",
    secretNames: [],
    targetName: null,
    runsAsAgent: false,
};

const SWITCH = { label: "Pause", disabledReason: null };

function automationOf(values: Partial<ChatAutomationData> = {}): ChatAutomationData {
    return {
        id: "a1",
        number: 881,
        title: "Release watch",
        status: "On",
        isOn: true,
        needsSomeone: false,
        nextAt: "2027-02-01T09:30:00+00:00",
        trigger: { ...TIME, localTime: "2027-02-01T10:30", timezone: "Europe/Amsterdam" },
        when: "1 Feb 2027 10:30 · Amsterdam",
        actionKey: "chat.send_message",
        actionLabel: "Send a message",
        actionInput: {},
        actionDetails: {},
        text: "What is missing?",
        version: 3,
        limit: "none",
        historyVersion: 0,
        updateHref: "/actions/UpdateAutomationCommand/a1",
        href: "/automations/a1",
        switch: SWITCH as never,
        delete: { label: "Delete", isDangerous: true, icon: null, disabledReason: null } as never,
        restricted: false,
        hasReview: false,
        source: null,
        destination: null,
        approve: null,
        decline: null,
        recipient: null,
        madeBy: null,
        check: null,
        integrations: [],
        ...values,
    };
}

const EXAMPLE = {
    key: "standup",
    icon: "list",
    tone: "blue",
    name: "Morning standup",
    when: "Weekdays 09:00",
    whenIcon: "clock",
    action: "Send a message",
    actionIcon: "speech",
    service: null,
} as unknown as AutomationExampleData;

/** The drafts of the chat, by the ids of what stands in it. */
function draftsOf(...ids: string[]): ChatDraftsData {
    return {
        items: ids.map((key) => ({ key, label: `Draft ${key}`, iconStatusLabel: "1 left" }) as AutomationListItemData),
        drafts: ids.map((id) => ({ id }) as AutomationDraftData),
        place: "inbox:c1",
        createHref: "/actions/CreateAutomationDraftCommand?then=stay",
        examples: [EXAMPLE],
        examplesHref: "/automations/new",
    };
}

function draw(items: ChatAutomationData[], canChange = true, drafts = draftsOf()) {
    const automations: ChatAutomationsData = {
        items,
        canChange,
        place: "inbox:c1",
        createHref: "/actions/CreateAutomationDraftCommand",
    };

    return mount(ChatAutomationsPanel, {
        props: { panel: PANEL, automations, drafts },
        global: { stubs: { PanelDraft: true } },
    });
}

beforeEach(() => {
    choose.mockClear();
    post.mockClear();
    readHistory.mockReset().mockResolvedValue({ runs: [], runNow: null });
    visit.mockClear();
    openAutomationId.value = null;
});

it("starts a draft that opens in the panel, and leads back to the list", async () => {
    const shown = draw([]);

    await shown.get("[data-start-fresh]").trigger("click");

    const [address, sent] = post.mock.calls[0];

    expect(address).toBe("/actions/CreateAutomationDraftCommand?then=stay");
    expect(sent).toMatchObject({ place: "inbox:c1", fields: { trigger: { type: "time" } } });

    await shown.setProps({ drafts: draftsOf("d1") });

    const opened = shown.getComponent({ name: "PanelDraft" });

    expect(opened.props("draft")).toEqual({ id: "d1" });
    opened.vm.$emit("back");
    await flushPromises();
    expect(shown.get("[data-chat-draft]").text()).toContain("1 left");
});

it("opens a draft of an example, and keeps the list while another draft comes in", async () => {
    const shown = draw([automationOf()]);

    await shown.setProps({ drafts: draftsOf("d1") });
    expect(shown.findComponent({ name: "PanelDraft" }).exists()).toBe(false);

    await shown.get('[data-automation-example="standup"]').trigger("click");
    expect(post.mock.calls[0][1]).toMatchObject({ place: "inbox:c1", example: "standup" });

    await shown.setProps({ drafts: draftsOf("d2", "d1") });
    expect(shown.getComponent({ name: "PanelDraft" }).props("draft")).toEqual({ id: "d2" });
});

it("shows who made the automation in its details", async () => {
    const shown = draw([automationOf({ madeBy: "Created by Bruno" })]);

    expect(shown.find("[data-automation-maker]").exists()).toBe(false);
    await shown.get('[data-automation="a1"] button').trigger("click");

    expect(shown.get("[data-automation-maker]").text()).toBe("Created by Bruno");
});

it("says in its row what an automation waits for", () => {
    const line = "When Sam says “blocked”";
    const trigger = { ...TIME, type: "said" as const, phrase: "blocked", actorId: "u1", line };
    const shown = draw([
        automationOf({ trigger, nextAt: null }),
        automationOf({ id: "a2", trigger, nextAt: null, isOn: false, status: "Off" }),
    ]);
    const lines = shown.findAll("[data-automation-line]").map((row) => row.text());

    expect(lines).toEqual([`${line} · Send a message`, `Off · ${line} · Send a message`]);
});

it("opens a row in place, and leads to its page to change it", async () => {
    const tryAgain = { label: "Try again", href: "/retry" };
    const runNow = { label: "Run now", href: "/run" };
    const failed = {
        id: "r1",
        at: "2027-01-01T09:30:00+00:00",
        until: null,
        startedAt: null,
        cause: "Schedule",
        outcome: "Failed",
        hasFailed: true,
        reason: "No access",
        tryAgain,
        href: null,
    };
    readHistory.mockResolvedValue({ runs: [failed], runNow });
    const shown = draw([automationOf({ limit: "daily" })]);

    expect(shown.find("[data-automation-details]").exists()).toBe(false);
    expect(readHistory).not.toHaveBeenCalled();
    await shown.get("[aria-expanded]").trigger("click");
    await flushPromises();
    expect(readHistory).toHaveBeenCalledWith("/automations/a1/history");
    expect(shown.get("[data-history-run]").text()).toContain("Failed: No access");
    await shown.get("[data-try-again]").trigger("click");
    expect(choose).toHaveBeenCalledWith(tryAgain);
    await shown.get("[data-run-now]").trigger("click");
    expect(choose).toHaveBeenCalledWith(runNow);

    expect(shown.get("[data-automation-edit]").attributes("href")).toBe("/automations/a1");
});

it("switches one off at once, and opens the page of one whose time is over", async () => {
    const finished = automationOf({ id: "a2", isOn: false, nextAt: null, status: "Done", switch: null });
    const shown = draw([automationOf(), finished]);
    const switches = shown.findAll("[data-automation-switch]");

    await switches[0].trigger("click");
    expect(choose).toHaveBeenCalledWith(SWITCH);

    await switches[1].trigger("click");
    await flushPromises();
    expect(choose).toHaveBeenCalledTimes(1);
    expect(visit).toHaveBeenCalledWith("/automations/a1");
});

it("shows who may only read the chat no way to change anything", () => {
    const shown = draw([automationOf()], false);

    expect(shown.find("[data-automation-switch]").exists()).toBe(false);
    expect(shown.find("[data-automation-new]").exists()).toBe(false);
});

it("shows the destination and posts a decision from the pending row", async () => {
    const approve = { label: "Approve", href: "/approve" } as NonNullable<ChatAutomationData["approve"]>;
    const decline = { label: "Decline", href: "/decline" } as NonNullable<ChatAutomationData["decline"]>;
    const shown = draw([
        automationOf({
            isOn: false,
            status: "Needs you",
            nextAt: null,
            hasReview: true,
            destination: { value: "c2", label: "Release team", place: "inbox:c2" },
            approve,
            decline,
        }),
    ]);

    expect(shown.find("[data-automation-switch]").exists()).toBe(false);
    await shown.get("[aria-expanded]").trigger("click");
    const details = shown.get("[data-automation-details]");
    expect(details.text()).toContain("Release team");
    expect(details.text()).toContain("What is missing?");
    expect(details.find("[data-automation-decline]").exists()).toBe(true);
    await details.get("[data-automation-approve]").trigger("click");
    expect(choose).toHaveBeenCalledWith(approve);
});
