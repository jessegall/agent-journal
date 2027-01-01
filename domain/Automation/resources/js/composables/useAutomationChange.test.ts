import { translate } from "@shared/translate";
// @vitest-environment happy-dom
import { nextTick, reactive } from "vue";
import { beforeEach, expect, it, vi } from "vitest";
import type { ChatAutomationData } from "@generated/types/automation";

type Options = { onSuccess: () => void; onFinish: () => void };

const sent = vi.fn();
let finish: () => void = () => {};
const page = vi.hoisted(() => ({ props: {} as Record<string, unknown> }));

vi.mock("@inertiajs/vue3", () => ({
    http: {},
    usePage: () => page,
    useForm: () => {
        let values: () => unknown = () => null;

        const form = reactive({
            errors: {},
            processing: false,
            transform(change: () => unknown) {
                values = change;

                return form;
            },
            post(_href: string, options: Options) {
                sent(values());
                form.processing = true;
                finish = () => {
                    form.processing = false;
                    options.onSuccess();
                    options.onFinish();
                };
            },
        });

        return form;
    },
}));

const { shownHint } = await import("@shared/examplePage");
const { savedValues, useAutomationChange } = await import("./useAutomationChange");

function automationOf(version: number): ChatAutomationData {
    return {
        id: "a1",
        title: "Standup",
        version,
        limit: "none",
        updateHref: "/actions/UpdateAutomationCommand/a1",
        trigger: { type: "said", phrase: "ready", actorId: null },
        source: { value: "c2", label: "Office" },
        actionKey: "chat.send_message",
        actionInput: { text: "Good morning", to: "c3" },
    } as unknown as ChatAutomationData;
}

beforeEach(() => {
    sent.mockClear();
    page.props = {};
});

it("keeps the chats of an automation in what it saves", () => {
    expect(savedValues(automationOf(3))).toEqual({
        title: "Standup",
        trigger: { type: "said", phrase: "ready", actorId: null, source: "c2" },
        limit: "none",
        action: { key: "chat.send_message", input: { text: "Good morning", to: "c3" } },
    });
});

it("sends one changed value with the others as they stand", () => {
    const { change } = useAutomationChange(() => automationOf(3));

    change({ limit: "daily" });

    expect(sent).toHaveBeenCalledWith({ ...savedValues(automationOf(3)), limit: "daily", version: 3 });
});

it("sends a change made meanwhile with the version the first one gave", async () => {
    let version = 3;
    const { change } = useAutomationChange(() => automationOf(version));

    change({ title: "Morning" });
    change({ limit: "daily" });

    expect(sent).toHaveBeenCalledTimes(1);

    version = 4;
    finish();
    await nextTick();

    expect(sent).toHaveBeenLastCalledWith(expect.objectContaining({ limit: "daily", version: 4 }));
});

it("sends nothing from an example, and says that it would save", () => {
    page.props = { example: { closeHref: "/automations", useDialog: null } };

    useAutomationChange(() => automationOf(3)).change({ limit: "daily" });

    expect(sent).not.toHaveBeenCalled();
    expect(shownHint.value?.text).toBe(translate("core.frontend.example.unavailable"));
});
