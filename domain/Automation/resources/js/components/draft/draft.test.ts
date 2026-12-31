import { translate } from "@shared/translate";
// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import { nextTick } from "vue";
import type { AutomationDraftData } from "@generated/types/automation";

type Visit = { onSuccess: (page: object) => void; onFinish: () => void };

const posts: { data: unknown; visit: Visit }[] = [];

vi.mock("@inertiajs/vue3", async (original) => ({
    ...(await original<typeof import("@inertiajs/vue3")>()),
    router: { post: (_href: string, data: unknown, visit: Visit) => posts.push({ data, visit }) },
    usePage: () => ({ props: { shell: { pagesLabel: "Pages" }, breadcrumbs: [] } }),
    useHttp: () => ({ cancel: vi.fn(), transform: () => ({ post: () => Promise.resolve(CHOICES) }) }),
}));

vi.mock("@shared/usePageActions", () => ({ useHostedActions: () => ({ choose: vi.fn(), linkOf: () => undefined }) }));

const { default: Draft } = await import("../../pages/automation/Draft.vue");

const CHOICES = {
    actions: [
        {
            value: "chat.send_message",
            label: "Send a message",
            icon: "speech",
            needsText: true,
            sendsToChat: true,
            joints: {},
            fields: [],
            required: [],
        },
    ],
    speakers: [],
    events: [],
    destinations: [{ value: "c2", label: "Release team", place: "inbox:c2" }],
    sources: [],
    checkTargets: [],
    integrations: [],
    limits: { title: 120, phrase: 80, command: 4000, hours: 168 },
    connectHref: "",
};

const action = (label: string, disabledReason: string | null = null) => ({ label, disabledReason, href: "/do" });

function draftOf(values: object = {}): AutomationDraftData {
    return {
        id: "d1",
        version: 1,
        title: "",
        name: "New automation",
        chat: "Talk",
        chatMark: null,
        recipient: "Ada",
        place: "inbox:c1",
        trigger: { type: "said", phrase: "stuck" },
        actionKey: "chat.send_message",
        actionInput: {},
        limit: "none",
        integrations: [],
        left: ["action.input.text"],
        leftLabel: "1 left",
        restricted: false,
        canChange: true,
        changeHref: "/change",
        moveHref: "/move",
        turnOn: action("Turn on", "1 left"),
        run: action("Run now", "1 left"),
        delete: action("Delete"),
        lastRun: null,
        approvals: [],
        ...values,
    } as unknown as AutomationDraftData;
}

async function draw(values: object = {}) {
    const shown = mount(Draft, {
        props: { draft: draftOf(values), draftRuns: [], breadcrumbs: [] },
        attachTo: document.body,
    });

    await flushPromises();

    return shown;
}

beforeEach(() => {
    posts.length = 0;
    document.body.innerHTML = "";
});

it("goes to the first field that is left", async () => {
    const shown = await draw();

    await shown.get("[data-draft-left]").trigger("click");

    expect(document.activeElement?.getAttribute("data-field")).toBe("action.input.text");
    expect(shown.get("[data-draft-saved]").text()).toBe("Saved");
});

it("says that a change was not saved, keeps it, and sends it again", async () => {
    const shown = await draw();

    await shown.get("[data-automation-name]").setValue("Stand-up");
    await shown.get("[data-automation-name]").trigger("blur");
    await vi.waitFor(() => expect(posts).toHaveLength(1));
    expect(shown.get("[data-draft-saved]").text()).toBe(translate("core.frontend.feedback.save_mark.saving"));

    posts[0].visit.onFinish();
    await nextTick();
    expect(shown.get("[data-draft-saved]").text()).toBe("Not saved");

    await shown.get("[data-save-again]").trigger("click");
    expect(posts[1].data).toEqual({ fields: { title: "Stand-up" } });
});

it("marks what somebody else changed and puts it back", async () => {
    const shown = await draw();

    await shown.setProps({ draft: draftOf({ version: 2, trigger: { type: "said", phrase: "done", actorId: "u1" } }) });
    await shown.get("[data-changed] button").trigger("click");

    expect(posts[0].data).toEqual({ fields: { trigger: { phrase: "stuck", actorId: null } } });
    expect(shown.find("[data-changed]").exists()).toBe(false);
});

it("saves the time zone it shows for a time that came without one, once its agent is done", async () => {
    const trigger = { type: "time", localTime: "2027-02-01T08:00", timezone: null, repeat: { type: "every_day" } };
    const left = ["trigger.timezone"];
    const shown = await draw({ trigger, left, isWriting: true });

    expect(posts).toHaveLength(0);

    await shown.setProps({ draft: draftOf({ trigger, left, isWriting: false }) });

    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;

    expect(posts.map(({ data }) => data)).toEqual([{ fields: { trigger: { timezone } } }]);
});

it("leaves the time zone a draft has", async () => {
    await draw({ trigger: { type: "time", localTime: "2027-02-01T08:00", timezone: "Asia/Tokyo" } });

    expect(posts).toHaveLength(0);
});

it("lists what its user approves", async () => {
    const approvals = [{ icon: "term", title: "Runs a command", line: "Website" }];
    const shown = await draw({ approvals, turnOn: action("Approve"), left: [], leftLabel: "Ready" });

    expect(shown.get("[data-automation-draft]").text()).toContain("Runs a command");
    expect(shown.text()).toContain("Approve");
    expect(shown.find("[data-draft-left]").exists()).toBe(false);
});

it("shows no fields to who may not change it", async () => {
    const shown = await draw({ canChange: false });

    expect(shown.find("[data-draft-fields]").exists()).toBe(false);
    expect(shown.find("[data-automation-name]").exists()).toBe(false);
});
