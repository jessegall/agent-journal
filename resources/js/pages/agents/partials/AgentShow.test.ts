// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { shallowMount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { agent as agentPage } from "@/routes/agents";
import type { AgentPageTargetData } from "@/generated/types/core";
import AgentSheet from "./AgentSheet.vue";
import AgentShow from "./AgentShow.vue";

vi.mock("@layouts/pageComponents", () => ({
    pageComponent: () => ({ template: "<div />" }),
}));

it("closes its sheet while the visit is pending and keeps it mounted until the transition ends", async () => {
    const visit = vi.spyOn(router, "visit").mockImplementation(() => undefined);
    const target: AgentPageTargetData = {
        id: "agent-1",
        name: "Agent",
        isRetired: false,
        liveSessionId: null,
        actions: { menuLabel: "Actions", menu: [], secondary: [] },
        tabs: [],
    };
    const tabComponent = { owner: null, path: "pages/agents/AgentGeneralTab" };
    const component = { owner: "Chat", path: "components/terminal/AgentTerminalView" };
    const view = shallowMount(AgentShow, {
        props: { target, tab: "general", tabComponent, sheet: { key: "terminal", label: "Terminal", component } },
    });

    try {
        const sheet = view.getComponent(AgentSheet);
        expect(sheet.props("isOpen")).toBe(true);

        sheet.vm.$emit("close");
        await view.vm.$nextTick();

        expect(visit).toHaveBeenCalledWith(
            agentPage(target.id).url,
            expect.objectContaining({ preserveState: true, preserveScroll: true }),
        );
        expect(sheet.props("isOpen")).toBe(false);

        await view.setProps({ sheet: null });
        expect(view.findComponent(AgentSheet).exists()).toBe(true);

        sheet.vm.$emit("closed");
        await view.vm.$nextTick();
        expect(view.findComponent(AgentSheet).exists()).toBe(false);
    } finally {
        view.unmount();
        visit.mockRestore();
    }
});
