import type { ChatAgentUsageData } from "@generated/types/chat";
import { inject, provide, type InjectionKey } from "vue";

/** How full the chat's agent is; null where nothing says so. */
type AgentUsage = () => ChatAgentUsageData | null;

const AGENT_USAGE: InjectionKey<AgentUsage> = Symbol("agent-usage");

/** Gives the head of the agent's menu below how full the agent is, read as it is drawn. */
export function provideAgentUsage(usage: AgentUsage): void {
    provide(AGENT_USAGE, usage);
}

/** How full the agent of this chat is. */
export function useAgentUsage(): AgentUsage {
    return inject(AGENT_USAGE, () => null);
}
