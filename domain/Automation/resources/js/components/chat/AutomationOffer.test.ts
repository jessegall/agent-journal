// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type { AutomationOfferData } from "@generated/types/automation";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { visit } }));

const { pendingAutomationDraft } = await import("../../openAutomation");
const { default: AutomationOffer } = await import("./AutomationOffer.vue");

const offer = {
    place: "inbox:c1",
    panelHref: "/chats/c1/automations",
    actions: ["chat.send_message"],
    speakers: [{ value: "ada", label: "Ada" }],
} as unknown as AutomationOfferData;

beforeEach(() => {
    visit.mockClear();
    pendingAutomationDraft.value = null;
});

it("offers an automation only for a typed sentence that asks for one, and opens it as a draft", async () => {
    const page = mount(AutomationOffer, {
        props: { offer, words: "If it gets worrying, tell them later", message: null },
    });

    expect(page.find("[data-make-automation]").exists()).toBe(false);

    await page.setProps({ words: "Every Friday at 16:00, tell me what we shipped" });
    await page.get("[data-make-automation]").trigger("click");

    expect(pendingAutomationDraft.value).toMatchObject({
        place: "inbox:c1",
        draft: {
            repeat: { type: "chosen_days", days: [5] },
            actionKey: "chat.send_message",
            text: "Tell me what we shipped",
        },
    });
    expect(visit).toHaveBeenCalledWith("/chats/c1/automations", { preserveScroll: true, preserveState: true });
});

it.each([
    ["ada", "ada"],
    ["someone who left", null],
])("waits for chosen words of %s", async (authorId, actorId) => {
    const page = mount(AutomationOffer, { props: { offer, words: "the files", message: { authorId } } });

    await page.get("[data-automate-selection]").trigger("click");

    expect(page.emitted("taken")).toHaveLength(1);
    expect(pendingAutomationDraft.value?.draft.trigger).toEqual({ type: "said", phrase: "the files", actorId });
});
