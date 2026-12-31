// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import Select from "@components/form/Select.vue";
import type {
    AutomationIntegrationData,
    ChatAutomationChoicesData,
    CheckResultData,
} from "@generated/types/automation";
import type { CreationFieldData } from "@generated/types/core";

const choose = vi.fn();
const post = vi.fn();
const listen =
    vi.fn<(event: string, listener: (payload: { trial: string; result: CheckResultData }) => void) => void>();

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    useHttp: () => ({ cancel: vi.fn(), transform: (values: () => unknown) => ({ post: () => post(values()) }) }),
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose, linkOf: () => undefined }) }));
vi.mock("@shared/useViewerEvent", () => ({ useViewerEvent: listen }));

const { default: WhenFields } = await import("./WhenFields.vue");
const { default: DoFields } = await import("./DoFields.vue");
const { default: LimitFields } = await import("./LimitFields.vue");
const { default: IntegrationsSection } = await import("./IntegrationsSection.vue");
const { default: LongText } = await import("./LongText.vue");

const field = (name: string, type: CreationFieldData["type"], options: object[] = []) =>
    ({ name, label: name, type, options }) as unknown as CreationFieldData;

const CHOICES = {
    actions: [
        {
            value: "chat.send_message",
            label: "Send a message",
            icon: "speech",
            needsText: true,
            sendsToChat: true,
            namesRecipient: false,
            joints: {},
            fields: [],
            required: [],
        },
        {
            value: "notifications.create",
            label: "Notify me",
            icon: "bell",
            needsText: false,
            sendsToChat: false,
            namesRecipient: true,
            joints: {},
            fields: [],
            required: [],
        },
        {
            value: "tasks.create",
            label: "Make task",
            icon: "todos",
            needsText: false,
            sendsToChat: false,
            namesRecipient: false,
            joints: { holder: "for", project: "in" },
            fields: [
                field("title", "text"),
                field("brief", "multiline"),
                field("holder", "choice", [{ value: "u1", label: "Sam" }]),
                field("project", "choice", [{ value: "p1", label: "Website" }]),
            ],
            required: ["title", "holder", "project"],
        },
    ],
    speakers: [{ value: "u1", label: "Sam" }],
    events: [{ value: "tasks.completed", label: "Task completed", icon: "todos", group: "Tasks", inputs: [] }],
    destinations: [{ value: "c2", label: "Release team", place: "inbox:c2" }],
    sources: [{ value: "c2", label: "Release team", place: "inbox:c2" }],
    checkTargets: [{ value: "project:p1", label: "Website" }],
    integrations: [{ key: "account:a1", reference: "account:a1", name: "Sentry", icon: "connections" }],
    limits: { title: 120, phrase: 80, command: 4000, hours: 168, minutes: 59, minutesMinimum: 5 },
    connectHref: "/integrations",
} as unknown as ChatAutomationChoicesData;

function optionsOf(choice: { props(): object }): { value: string | number; label: string }[] {
    return (choice.props() as { options: { value: string | number; label: string }[] }).options;
}

function select(shown: ReturnType<typeof mount>, mark: string, value: string | number): void {
    const line = shown.get(`[${mark}]`).element;
    const found = shown.findAllComponents(Select).find((one) => line.contains(one.element));

    found!.vm.$emit("update:modelValue", value);
}

beforeEach(() => {
    choose.mockClear();
    listen.mockClear();
    post.mockReset().mockResolvedValue({ times: [] });
});

describe("when an automation runs", () => {
    const when = (trigger: object) => mount(WhenFields, { props: { trigger, choices: CHOICES, place: "inbox:c1" } });

    it("changes only the value that was chosen", async () => {
        const shown = when({
            type: "time",
            localTime: "2027-02-01T09:00",
            timezone: "Europe/London",
            repeat: { type: "every_day" },
        });

        select(shown, "data-repeat-type", "chosen_days");
        await shown.get('[data-field="trigger.localTime"]').setValue("10:30");

        expect(shown.emitted("change")).toEqual([[{ repeat: { type: "chosen_days" } }]]);
        expect(shown.emitted("type")).toEqual([[{ localTime: "2027-02-01T10:30", timezone: "Europe/London" }]]);
    });

    it("asks the minutes between runs within their limits", async () => {
        const shown = when({ type: "time", localTime: "2027-02-01T09:00", repeat: { type: "minutes", minutes: 15 } });
        const minutes = shown.get<HTMLInputElement>("[data-repeat-minutes] input, input[data-repeat-minutes]");

        expect([minutes.element.min, minutes.element.max]).toEqual(["5", "59"]);
        await minutes.setValue("20");

        expect(shown.emitted("type")).toEqual([[{ repeat: { minutes: 20 } }]]);
    });

    it("shows a day only for a time that needs one", async () => {
        const shown = when({ type: "time", localTime: "2027-02-01T09:00", repeat: { type: "every_day" } });

        expect(shown.find("[data-automation-day]").exists()).toBe(false);
        await shown.setProps({ trigger: { type: "time", localTime: "2027-02-01T09:00", repeat: { type: "once" } } });
        expect(shown.get<HTMLInputElement>("[data-automation-day]").element.value).toBe("2027-02-01");
    });

    it("waits for words in a chat, and for those of one speaker only in its own", async () => {
        const shown = when({ type: "said", phrase: "stuck" });

        select(shown, "data-automation-speaker", "u1");
        select(shown, "data-automation-source", "c2");
        expect(shown.emitted("change")).toEqual([
            [{ actorId: "u1" }],
            [{ source: "c2", actorId: null, subject: null }],
        ]);

        await shown.setProps({ trigger: { type: "said", phrase: "stuck", source: "c2" } });
        expect(shown.find("[data-automation-speaker]").exists()).toBe(false);
    });

    it("offers what happens in a chat beside the time, the words and the check", async () => {
        const shown = when({ type: "event", key: "tasks.completed" });
        await shown.get('[data-field="trigger.type"]').trigger("click");

        const offers = shown.findAll("[data-trigger-offer]");

        expect(offers).toHaveLength(4);
        await offers.find((offer) => offer.text() === "Check fails")!.trigger("click");
        expect(shown.emitted("change")).toEqual([[{ type: "check" }]]);
    });

    it("runs a check once and says how it went", async () => {
        const shown = when({ type: "check", command: "npm test", target: "project:p1", everyMinutes: 45 });

        expect(optionsOf(shown.findAllComponents(Select)[0]).map(({ value }) => value)).toContain(45);

        await shown.get("[data-preview-check]").trigger("click");
        await flushPromises();

        expect(post).toHaveBeenCalledWith({
            place: "inbox:c1",
            target: "project:p1",
            command: "npm test",
            trial: expect.any(String),
        });
        expect(shown.get("[role=status]").text()).toContain("Running");

        const [request] = post.mock.lastCall!;
        const [, receive] = listen.mock.lastCall!;
        const result = { status: "passing", output: "42 passed", reason: "", exitCode: 0 } as CheckResultData;
        receive({ trial: "other", result });
        await flushPromises();
        expect(shown.get("[role=status]").text()).toContain("Running");

        receive({ trial: request.trial, result });
        await flushPromises();
        expect(shown.get("[role=status]").text()).toContain("Passed");
        expect(shown.text()).toContain("42 passed");
    });
});

describe("what an automation does", () => {
    const does = (actionKey: string, input: Record<string, string> = {}) =>
        mount(DoFields, { props: { actionKey, input, recipient: "Ada", choices: CHOICES } });

    it("sends its words to this chat or another one", async () => {
        const shown = does("chat.send_message", { text: "Good morning", to: "c2" });

        select(shown, "data-automation-to", "");
        await shown.get('[data-field="action.input.text"]').setValue("");

        expect(shown.emitted("change")).toEqual([[{ input: { to: null } }]]);
        expect(shown.emitted("type")).toEqual([[{ input: { text: null } }]]);
    });

    it("says who a notice is for", () => {
        expect(does("notifications.create").get("[data-automation-recipient]").text()).toBe("to Ada");
    });

    it("puts the choices of an action on its line and its words below", async () => {
        const shown = does("tasks.create", { title: "Update" });

        expect(shown.text()).toMatch(/for.*in/s);
        select(shown, 'data-field="action.input.project"', "p1");
        await shown.get('[data-field="action.input.title"]').setValue("Update the packages");

        expect(shown.emitted("change")).toEqual([[{ input: { project: "p1" } }]]);
        expect(shown.emitted("type")).toEqual([[{ input: { title: "Update the packages" } }]]);
    });
});

describe("the limits of an automation", () => {
    it("holds missed times and an end only for a time that comes back", async () => {
        const trigger = { type: "time" as const, repeat: { type: "every_day" as const, until: "2027-03-01" } };
        const shown = mount(LimitFields, { props: { fields: { trigger } } });

        expect(shown.findAll("[data-limit-row]")).toHaveLength(3);
        select(shown, "data-repeat-ends", "never");
        select(shown, "data-limit", "daily");
        expect(shown.emitted("change")).toEqual([[{ trigger: { repeat: { until: null } } }], [{ limit: "daily" }]]);

        await shown.setProps({ fields: { trigger: { type: "said" } } });
        expect(shown.findAll("[data-limit-row]")).toHaveLength(1);
    });
});

describe("the integrations of an automation", () => {
    const integration = (values: Partial<AutomationIntegrationData>): AutomationIntegrationData => ({
        image: null,
        key: "account:a1",
        reference: "account:a1",
        name: "Sentry",
        icon: "connections",
        state: "connected",
        stateLabel: "Connected",
        hasChanges: true,
        changes: "ask",
        canManage: true,
        href: "/integrations/a1",
        action: null,
        ...values,
    });

    const draw = (integrations: AutomationIntegrationData[]) =>
        mount(IntegrationsSection, { props: { integrations, choices: CHOICES }, attachTo: document.body });

    it("lets its owner allow all changes, and nobody else", () => {
        const mine = draw([integration({})]);

        mine.findComponent(Select).vm.$emit("update:modelValue", "allow");
        expect(mine.emitted("change")).toEqual([[{ "account:a1": { changes: "allow" } }]]);
        expect(
            draw([integration({ canManage: false })])
                .findComponent(Select)
                .exists(),
        ).toBe(false);
        expect(draw([integration({ hasChanges: false })]).text()).toContain("Read only");
    });

    it("shows what helps one that cannot be used yet", async () => {
        const action = { label: "Sign in", href: "/integrations/a1" } as never;
        const shown = draw([integration({ state: "sign_in_needed", stateLabel: "Sign-in needed", action })]);

        expect(shown.text()).toContain("Sign-in needed");
        await shown
            .findAll("button")
            .find((button) => button.text() === "Sign in")!
            .trigger("click");
        expect(choose).toHaveBeenCalledWith(action);
    });

    it("offers to connect one that is not connected, or to take it away", async () => {
        const action = { label: "Connect", href: "/integrations" } as never;
        const missing = { key: "name:Sentry", state: "not_connected", stateLabel: "Not connected", action } as const;
        const shown = draw([integration(missing)]);

        expect(shown.text()).toContain("Not connected");
        expect(shown.text()).toContain("Connect");
        await shown.get('[aria-label="Remove"]').trigger("click");
        expect(shown.emitted("change")).toEqual([[{ "name:Sentry": null }]]);
    });

    it("takes one that is gone away, and adds one from the menu", async () => {
        const shown = draw([
            integration({ key: "account:old", reference: "account:old", state: "gone", stateLabel: "Gone" }),
        ]);

        await shown.get('[aria-label="Remove"]').trigger("click");
        await shown.get('[aria-label="Add integration"]').trigger("click");
        await flushPromises();
        await shown.get("[data-setting-line] [role^=menuitem]").trigger("click");

        expect(shown.emitted("change")).toEqual([[{ "account:old": null }], [{ "account:a1": {} }]]);
    });
});

it("opens a long text only when somebody wants to see all of it", async () => {
    const height = vi.spyOn(HTMLElement.prototype, "scrollHeight", "get").mockReturnValue(900);
    const shown = mount(LongText, { props: { modelValue: "Long", label: "Message" } });

    await flushPromises();
    await shown.get("[data-show-all]").trigger("click");
    expect(shown.find("[data-show-all]").exists()).toBe(false);
    height.mockRestore();
});
