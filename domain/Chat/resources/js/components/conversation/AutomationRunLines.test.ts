// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { ChatMomentEntryData } from "@generated/types/chat";
import { conversationKey } from "../../conversationHost";
import { openAutomationId } from "../../openAutomation";

const visit = vi.fn();

vi.mock("@inertiajs/vue3", () => ({ router: { visit } }));

const { default: AutomationRunLines } = await import("./AutomationRunLines.vue");

function entryOf(id: string, outcome: string, reason: string | null): ChatMomentEntryData {
    const run = { id, at: "2026-01-01T09:03:00+00:00", outcome, hasFailed: reason !== null, reason };

    return { id, moment: { label: "Release watch", automationId: "a1", run } } as unknown as ChatMomentEntryData;
}

it("draws each run as one line, and opens its automation in the card", async () => {
    const entries = [entryOf("r1", "Sent", null), entryOf("r2", "Failed", "No access")];
    const page = mount(AutomationRunLines, {
        props: { entries },
        global: { provide: { [conversationKey as symbol]: () => "c1" } },
    });
    const lines = page.findAll("[data-automation-run-line]");

    expect(lines[0].text()).toContain("Release watch · Sent");
    expect(lines[1].text()).toContain("Release watch · Failed: No access");

    await lines[0].trigger("click");
    expect(openAutomationId.value).toBe("a1");
    expect(visit).toHaveBeenCalledWith(expect.objectContaining({ url: "/chats/c1/automations" }), expect.anything());
});
