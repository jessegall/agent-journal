// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { reactive } from "vue";
import { beforeEach, expect, it, vi } from "vitest";
import Select from "@components/form/Select.vue";
import type { CreationFieldData, CreationOptionData } from "@generated/types/core";
import type {
    ChatAutomationChoicesData,
    ChatAutomationData,
    ChatAutomationsData,
    ChatAutomationTriggerData,
} from "@generated/types/automation";
import type { ChatPanelData } from "@generated/types/chat";

const choose = vi.fn();
const post = vi.fn();
const readHistory = vi.fn();
const readChoices = vi.fn();
let sentValues: () => unknown = () => null;
let refusal: Record<string, string> = {};

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    useHttp: () => ({
        get: readHistory,
        cancel: vi.fn(),
        transform: (values: () => unknown) => ({
            post: (url: string) => (url === "/automation-choices" ? readChoices(values()) : Promise.resolve(null)),
        }),
    }),
    useForm: (values: Record<string, unknown>) => {
        const form = reactive({
            ...values,
            errors: {} as Record<string, string>,
            processing: false,
            transform(change: (values: Record<string, unknown>) => unknown) {
                sentValues = () => change(form);

                return form;
            },
            post(href: string, options: { onSuccess: () => void }) {
                post(href, sentValues());
                form.errors = refusal;

                if (Object.keys(refusal).length === 0) options.onSuccess();
            },
        });

        return form;
    },
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose, linkOf: () => undefined }) }));

const { default: ChatAutomationsPanel } = await import("./ChatAutomationsPanel.vue");
const { openAutomationId, pendingAutomationDraft } = await import("../../openAutomation");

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

const CHOICES: ChatAutomationChoicesData = {
    actions: [
        { value: "chat.send_message", label: "Send a message", needsText: true, fields: [], required: [] },
        { value: "notifications.create", label: "Notify me", needsText: false, fields: [], required: [] },
    ],
    speakers: [{ value: "u1", label: "Sam" }],
    events: [],
    destinations: [{ value: "c2", label: "Release team" }],
    sources: [{ value: "c2", label: "Release team" }],
    checkTargets: [],
    integrations: [],
    connectHref: "",
};

function draw(items: ChatAutomationData[], canChange = true) {
    const automations: ChatAutomationsData = {
        items,
        canChange,
        place: "inbox:c1",
        createHref: "/actions/CreateAutomationCommand",
    };

    return mount(ChatAutomationsPanel, { props: { panel: PANEL, automations } });
}

beforeEach(() => {
    choose.mockClear();
    post.mockClear();
    readHistory.mockReset().mockResolvedValue({ runs: [], runNow: null });
    readChoices.mockReset().mockResolvedValue(CHOICES);
    refusal = {};
    openAutomationId.value = null;
    pendingAutomationDraft.value = null;
});

it("opens a prefilled word trigger for its own chat and waits for Save", async () => {
    pendingAutomationDraft.value = {
        place: "inbox:other",
        draft: { trigger: { type: "said", phrase: "Other", actorId: null }, title: "Other" },
    };
    const shown = draw([]);

    expect(shown.find("form").exists()).toBe(false);
    pendingAutomationDraft.value = {
        place: "inbox:c1",
        draft: { trigger: { type: "said", phrase: "Blocked", actorId: "u1" }, title: "Blocked" },
    };
    await flushPromises();

    expect((shown.get("[data-automation-phrase] input").element as HTMLInputElement).value).toBe("Blocked");
    expect(post).not.toHaveBeenCalled();

    await shown.get("[data-automation-text] textarea").setValue("What is missing?");
    await shown.findAll("[data-limit] button")[1].trigger("click");
    await shown.get("form").trigger("submit");

    expect(post).toHaveBeenCalledWith(
        "/actions/CreateAutomationCommand",
        expect.objectContaining({ trigger: { type: "said", phrase: "Blocked", actorId: "u1" }, limit: "hourly" }),
    );
});

it("shows who made the automation in its details", async () => {
    const shown = draw([automationOf({ madeBy: "Made by Bruno" })]);

    expect(shown.find("[data-automation-maker]").exists()).toBe(false);
    await shown.get('[data-automation="a1"] button').trigger("click");

    expect(shown.get("[data-automation-maker]").text()).toBe("Made by Bruno");
});

it("makes a new automation from the time, the action and the name", async () => {
    const shown = draw([]);

    expect(shown.text()).toContain("No automations");
    await shown.get("[data-automation-new]").trigger("click");
    await flushPromises();
    await shown.get("input[data-automation-time]").setValue("2027-02-01T10:30");
    await shown.findAll("[data-limit] button")[1].trigger("click");
    await shown.get('[data-automation-action="notifications.create"]').trigger("click");
    expect(shown.get("[data-automation-save]").attributes("disabled")).toBeDefined();
    await shown.get("[data-automation-name] input").setValue("Release watch");
    await shown.get("form").trigger("submit");

    expect(post).toHaveBeenCalledWith(
        "/actions/CreateAutomationCommand",
        expect.objectContaining({
            title: "Release watch",
            place: "inbox:c1",
            limit: "hourly",
            trigger: expect.objectContaining({ localTime: "2027-02-01T10:30" }),
            action: { key: "notifications.create", input: { text: "" } },
        }),
    );
    expect(shown.find("form").exists()).toBe(false);
});

it("makes one that waits for a word, and sends nothing of the time that was typed before", async () => {
    const shown = draw([]);

    await shown.get("[data-automation-new]").trigger("click");
    await flushPromises();
    await shown.get("input[data-automation-time]").setValue("2027-02-01T10:30");
    await shown.get('[data-automation-trigger="said"]').trigger("click");
    await shown.get("[data-automation-text] textarea").setValue("What is missing?");
    await shown.get("[data-automation-name] input").setValue("Release watch");
    expect(shown.find("input[data-automation-time]").exists()).toBe(false);
    expect(shown.get("[data-automation-save]").attributes("disabled")).toBeDefined();
    await shown.get("[data-automation-phrase] input").setValue("blocked");
    await shown.get("form").trigger("submit");

    expect(post).toHaveBeenCalledWith(
        "/actions/CreateAutomationCommand",
        expect.objectContaining({ trigger: { type: "said", phrase: "blocked", actorId: null } }),
    );
});

it("saves the task fields chosen for an event rule", async () => {
    const shown = draw([]);
    const option = (value: string, label: string): CreationOptionData => ({
        value,
        label,
        parentValue: null,
        note: null,
        isUnavailable: false,
        icon: null,
        dialog: null,
    });
    const field = (
        name: string,
        type: CreationFieldData["type"],
        options: CreationOptionData[] = [],
    ): CreationFieldData => ({
        name,
        label: name,
        type,
        options,
        chosen: [],
        placeholder: null,
        value: null,
        hint: null,
        parentName: null,
        component: null,
    });
    readChoices.mockResolvedValue({
        ...CHOICES,
        events: [{ value: "tasks.completed", label: "Task completed" }],
        actions: [
            ...CHOICES.actions,
            {
                value: "tasks.create",
                label: "Make task",
                needsText: false,
                required: ["title", "holder", "project"],
                fields: [
                    field("title", "text"),
                    field("brief", "multiline"),
                    field("holder", "choice", [option("u1", "Sam")]),
                    field("project", "choice", [option("p1", "Website")]),
                ],
            },
        ],
    });

    await shown.get("[data-automation-new]").trigger("click");
    await flushPromises();
    await shown.get('[data-automation-trigger="tasks.completed"]').trigger("click");
    const source = shown.getComponent(Select);
    source.vm.$emit("update:modelValue", "c2");
    await shown.get('[data-automation-action="tasks.create"]').trigger("click");
    await shown.get("[data-automation-name] input").setValue("Release watch");
    await shown.get('[data-creation-field="title"] input').setValue("Check the release");
    await shown.get('[data-creation-field="brief"] textarea').setValue("Record the result.");
    expect(shown.get("[data-automation-save]").attributes("disabled")).toBeDefined();
    shown.get('[data-creation-field="holder"]').getComponent(Select).vm.$emit("update:modelValue", "u1");
    await flushPromises();
    shown.get('[data-creation-field="project"]').getComponent(Select).vm.$emit("update:modelValue", "p1");
    await flushPromises();
    await shown.get("form").trigger("submit");

    expect(post).toHaveBeenCalledWith(
        "/actions/CreateAutomationCommand",
        expect.objectContaining({
            trigger: { type: "event", key: "tasks.completed", subject: null, source: "c2" },
            action: {
                key: "tasks.create",
                input: { title: "Check the release", brief: "Record the result.", holder: "u1", project: "p1" },
            },
        }),
    );
});

it("reads what one can choose from only once the form opens, and again after it failed", async () => {
    readChoices.mockRejectedValueOnce(new Error("No connection"));
    const shown = draw([automationOf()]);

    await flushPromises();
    expect(readChoices).not.toHaveBeenCalled();

    await shown.get("[data-automation-new]").trigger("click");
    await flushPromises();
    expect(readChoices).toHaveBeenCalledExactlyOnceWith({ place: "inbox:c1" });
    expect(shown.find("form").exists()).toBe(false);

    await shown.get("[data-panel-failed] button").trigger("click");
    await flushPromises();
    expect(shown.find("[data-automation-action]").exists()).toBe(true);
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

it("opens a row in place and changes it in the same form, from the version it was opened on", async () => {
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

    await shown.get("[data-automation-edit]").trigger("click");
    await flushPromises();
    await shown.setProps({ automations: { ...shown.props("automations"), items: [automationOf({ version: 4 })] } });
    await shown.get("[data-automation-name] input").setValue("Morning check");
    await shown.get("form").trigger("submit");

    expect(post).toHaveBeenCalledWith(
        "/actions/UpdateAutomationCommand/a1",
        expect.objectContaining({
            title: "Morning check",
            version: 3,
            limit: "daily",
            action: expect.objectContaining({ input: { text: "What is missing?" } }),
        }),
    );
});

it("keeps what was typed when the automation changed meanwhile", async () => {
    refusal = { form: "Release watch changed since you opened it." };
    const shown = draw([automationOf()]);

    await shown.get("[aria-expanded]").trigger("click");
    await shown.get("[data-automation-edit]").trigger("click");
    await flushPromises();
    await shown.get("[data-automation-name] input").setValue("Morning check");
    await shown.get("form").trigger("submit");

    expect(shown.get("[role=alert]").text()).toContain("changed since you opened it");
    expect(shown.get<HTMLInputElement>("[data-automation-name] input").element.value).toBe("Morning check");
});

it("switches one off at once, and asks for another time when its time is over", async () => {
    const finished = automationOf({ id: "a2", isOn: false, nextAt: null, status: "Done", switch: null });
    const shown = draw([automationOf(), finished]);
    const switches = shown.findAll("[data-automation-switch]");

    await switches[0].trigger("click");
    expect(choose).toHaveBeenCalledWith(SWITCH);

    await switches[1].trigger("click");
    await flushPromises();
    expect(choose).toHaveBeenCalledTimes(1);
    expect(shown.find("form").exists()).toBe(true);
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
            destination: { value: "c2", label: "Release team" },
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

it("sends a different destination chosen in the message form", async () => {
    const shown = draw([]);

    await shown.get("[data-automation-new]").trigger("click");
    await flushPromises();
    await shown.get("input[data-automation-time]").setValue("2027-02-01T10:30");
    await shown.get("[data-automation-name] input").setValue("Release watch");
    await shown.get("[data-automation-text] textarea").setValue("Ready");
    const to = shown.findAllComponents(Select).find((field) => field.find("[data-automation-to]").exists());
    expect(to).toBeDefined();
    to?.vm.$emit("update:modelValue", "c2");
    await shown.get("form").trigger("submit");

    expect(post).toHaveBeenCalledWith(
        "/actions/CreateAutomationCommand",
        expect.objectContaining({ action: { key: "chat.send_message", input: { text: "Ready", to: "c2" } } }),
    );
});
