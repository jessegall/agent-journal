import type { ChatAgentBarData, ChatStopData } from "@generated/types/chat";

/** The bar as it is drawn: with the newest stop, and with whether the agent works. */
export type ShownAgentBar = ChatAgentBarData & { isWorking: boolean };

/**
 * The bar with the stop, which comes in on its own between two reads of the bar. The agent works while there is a turn to
 * stop, once its start is over.
 */
export function shownAgentBarOf(bar: ChatAgentBarData, stop: ChatStopData | null): ShownAgentBar {
    return { ...bar, stop, isWorking: stop !== null && bar.startLine === null };
}
