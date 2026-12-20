import { translate } from "@shared/translate";

/** The states an agent's mark and the dot above the composer show. */
export type AgentState = "starting" | "idle" | "working" | "waiting" | "failed" | "offline";

/** The word each agent state reads as: the mark's accessible label and the dot's word. */
export const agentStateWords: Record<AgentState, string> = {
    starting: translate("core.frontend.display.agent_state.starting"),
    idle: translate("core.frontend.display.agent_state.idle"),
    working: translate("core.frontend.display.agent_state.working"),
    waiting: translate("core.frontend.display.agent_state.waiting_on_you"),
    failed: translate("core.frontend.display.agent_state.failed"),
    offline: translate("core.frontend.display.agent_state.offline"),
};
