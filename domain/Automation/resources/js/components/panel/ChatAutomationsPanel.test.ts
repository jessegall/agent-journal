// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type { ChatAutomationData, ChatAutomationsData, ChatAutomationTriggerData } from "@generated/types/automation";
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
    hasDefaultName: false,
    explanation: "",
    shownCommand: "",
    secretNames: [],
    targetName: null,
    runsAsAgent: false,
};

const SWITCH = { label: "Turn off", disabledReason: null };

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

function draw(items: ChatAutomationData[], canChange = true) {
    const automations: ChatAutomationsData = {
        items,
        canChange,
        place: "inbox:c1",
        createHref: "/actions/CreateAutomationDraftCommand",
    };

    return mount(ChatAutomationsPanel, { props: { panel: PANEL, automations } });
}

beforeEach(() => {
    choose.mockClear();
    post.mockClear();
    readHistory.mockReset().mockResolvedValue({ runs: [], runNow: null });
    visit.mockClear();
    openAutomationId.value = null;
});

it("starts a draft of a new automation, which comes back every morning", async () => {
    const shown = draw([]);

    expect(shown.text()).toContain("No automations");
    await shown.get("[data-automation-new]").trigger("click");

    expect(post).toHaveBeenCalledWith("/actions/CreateAutomationDraftCommand", {
        place: "inbox:c1",
        fields: {
            trigger: expect.objectContaining({
                type: "time",
                localTime: expect.stringMatching(/T09:00$/),
                repeat: { type: "every_day" },
            }),
            action: { key: "chat.send_message" },
        },
    });
});

it("shows who made the automation in its details", async () => {
    const shown = draw([automationOf({ madeBy: "Made by Bruno" })]);

    expect(shown.find("[data-automation-maker]").exists()).toBe(false);
    await shown.get('[data-automation="a1"] button').trigger("click");

    expect(shown.get("[data-automation-maker]").text()).toBe("Made by Bruno");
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
