import { effectScope, reactive } from "vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { ChatAgentChoicesData } from "@generated/types/chat";

type Sending = { onError: () => void; onFinish: () => void };

const sent: { effort: string; options: Sending }[] = [];

vi.mock("@inertiajs/vue3", () => ({
    useForm: (data: { account: string; model: string; effort: string }) => {
        const form = reactive({
            ...data,
            processing: false,
            post(_url: string, options: Sending) {
                form.processing = true;
                sent.push({ effort: form.effort, options });
            },
        });

        forms.push(form);

        return form;
    },
}));

vi.mock("../conversationHost", () => ({ useConversationHost: () => ({ nameOf: (value: string) => value }) }));

const forms: { processing: boolean; effort: string }[] = [];

const { useAgentChoices } = await import("./useAgentChoices");

const SAVE_DELAY = 300;

function choicesAt(effort: string): ChatAgentChoicesData {
    return { account: "work", model: "opus", effort, saveHref: "/save" } as unknown as ChatAgentChoicesData;
}

function openMenu(effort: string) {
    return effectScope().run(() => useAgentChoices(() => choicesAt(effort)))!;
}

function finish(index: number): void {
    forms[0]!.processing = false;
    sent[index]!.options.onFinish();
}

describe("useAgentChoices", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        sent.length = 0;
        forms.length = 0;
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it("saves the last choice after the one that is still on its way", () => {
        const menu = openMenu("xhigh");

        menu.chooseEffort("high");
        vi.advanceTimersByTime(SAVE_DELAY);

        menu.chooseEffort("medium");
        vi.advanceTimersByTime(SAVE_DELAY);

        expect(sent.map((save) => save.effort)).toEqual(["high"]);

        finish(0);

        expect(sent.map((save) => save.effort)).toEqual(["high", "medium"]);

        finish(1);

        expect(sent).toHaveLength(2);
    });

    it("keeps a newer choice when the one before it is refused", () => {
        const menu = openMenu("xhigh");

        menu.chooseEffort("high");
        vi.advanceTimersByTime(SAVE_DELAY);
        menu.chooseEffort("medium");
        vi.advanceTimersByTime(SAVE_DELAY);
        sent[0]!.options.onError();

        expect(menu.values.effort).toBe("medium");
    });

    it("goes back to what is saved when the only choice is refused", () => {
        const menu = openMenu("xhigh");

        menu.chooseEffort("high");
        vi.advanceTimersByTime(SAVE_DELAY);
        sent[0]!.options.onError();

        expect(menu.values.effort).toBe("xhigh");
    });
});
