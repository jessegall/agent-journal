// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { AgentToolCallsData } from "@shared/CoreTypes";

type ReloadOptions = {
    only: string[];
    data: Record<string, string>;
    onSuccess: (page: { props: Record<string, unknown> }) => void;
};

const reloads: ReloadOptions[] = [];

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    router: { reload: (options: ReloadOptions) => reloads.push(options) },
}));

const { default: AgentActivityView } = await import("./AgentActivityView.vue");

const activity: AgentToolCallsData = {
    agentName: "Reader",
    items: [
        {
            id: "01JCALL00000000000000000001",
            tool: "messages_send",
            outcome: "ok",
            isRefused: false,
            milliseconds: 40,
            calledAt: "2026-12-05T16:00:00+00:00",
        },
    ],
};

describe("AgentActivityView", () => {
    it("reads an opened call once, as the page's toolCall prop and nothing else, and shows what it sent and got back", async () => {
        const view = mount(AgentActivityView, { props: { agentId: "01JAGENT0000000000000000001", activity } });

        await view.get("[data-tool-call] button").trigger("click");
        reloads[0].onSuccess({ props: { toolCall: { arguments: '{"to":"owner"}', reply: '{"sent":true}' } } });
        await flushPromises();
        await view.get("[data-tool-call] button").trigger("click");
        await view.get("[data-tool-call] button").trigger("click");

        expect(reloads).toHaveLength(1);
        expect(reloads[0]).toMatchObject({ only: ["toolCall"], data: { call: activity.items[0].id } });
        expect(view.get("[data-tool-call-detail]").text()).toContain("owner");
    });
});
