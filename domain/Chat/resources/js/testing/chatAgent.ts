import type { AgentOptionData, AgentStatusData } from "@generated/types/chat";

export function chatAgentStatus(
    sessionState: AgentStatusData["sessionState"],
    label: string,
    reason: string | null = null,
): AgentStatusData {
    return {
        sessionState,
        label,
        reason,
        isStartRefused: false,
        remedy: null,
        commandOutcome: null,
        observationAgeSeconds: null,
        actions: [],
        isProcessConfirmed: false,
    };
}

export function chatAgent(id: string, name: string, fields: Partial<AgentOptionData> = {}): AgentOptionData {
    const retired = fields.isRetired === true;

    return {
        id,
        name,
        profileKey: "journal-main",
        isRetired: retired,
        presence: retired ? "retired" : "idle",
        presenceLabel: retired ? "Retired" : "Idle",
        sessionId: null,
        actions: [],
        sessionDriver: null,
        sessionDriverLabel: null,
        sessionModel: null,
        sessionEffort: null,
        inboxId: null,
        unreadCount: 0,
        lastActiveAt: null,
        waitsOnYou: false,
        workspace: null,
        scratchFolderDescription: null,
        projectRevision: 0,
        projectAccess: [],
        status: retired ? chatAgentStatus("retired", "Retired") : chatAgentStatus("idle", "Idle"),
        ...fields,
    };
}
