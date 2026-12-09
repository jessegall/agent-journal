// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { AgentOptionData, StatusActionData } from "@generated/types/chat";
import { newProviderSession, retryProviderSession } from "@shared/sessionStarts";
import { sendPageAction } from "@shared/pageActions";
import ProviderSessionRecovery from "./ProviderSessionRecovery.vue";

vi.mock("@shared/pageActions", () => ({ sendPageAction: vi.fn() }));

const reason = "The provider refused to open the session: no conversation found.";

function agentWith(actions: StatusActionData[]): AgentOptionData {
    return {
        id: "agent-2",
        name: "Agent 2",
        status: { sessionStatus: "idle", label: "Recovery required", reason, actions },
    } as unknown as AgentOptionData;
}

const retry: StatusActionData = { type: "retry-provider-session", label: "Resume the same session" };
const fresh: StatusActionData = { type: "new-provider-session", label: "Start a new session" };

describe("ProviderSessionRecovery", () => {
    it("offers the two ways on with the provider's words and posts the one chosen", async () => {
        const recovery = mount(ProviderSessionRecovery, { props: { agent: agentWith([retry, fresh]) } });

        expect(recovery.get("[data-provider-recovery] p").text()).toBe(reason);
        expect(recovery.get('[data-recovery-choice="retry-provider-session"]').text()).toBe(retry.label);

        await recovery.get('[data-recovery-choice="new-provider-session"]').trigger("click");
        expect(sendPageAction).toHaveBeenCalledWith(newProviderSession("agent-2"), {}, { only: ["chat"] });

        await recovery.get('[data-recovery-choice="retry-provider-session"]').trigger("click");
        expect(sendPageAction).toHaveBeenCalledWith(retryProviderSession("agent-2"), {}, { only: ["chat"] });
    });

    it("draws nothing while no recovery is offered", () => {
        const recovery = mount(ProviderSessionRecovery, { props: { agent: agentWith([]) } });

        expect(recovery.find("[data-provider-recovery]").exists()).toBe(false);
    });
});
