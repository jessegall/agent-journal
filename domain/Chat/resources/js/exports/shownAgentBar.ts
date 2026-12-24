import type { ChatAgentBarData, ChatStopData } from "@generated/types/chat";

/** The bar as it is drawn: with the newest stop, and with whether the agent works. */
export type ShownAgentBar = ChatAgentBarData & { isWorking: boolean };

/** Whether the agent works: there is a turn to stop, and its start is over. */
export function isAgentWorking(bar: ChatAgentBarData, stop: ChatStopData | null): boolean {
    return stop !== null && bar.startLine === null;
}

/** The bar with the stop, which comes in on its own between two reads of the bar. */
export function shownAgentBarOf(bar: ChatAgentBarData, stop: ChatStopData | null): ShownAgentBar {
    return { ...bar, stop, isWorking: isAgentWorking(bar, stop) };
}
