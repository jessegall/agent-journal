import type { AgentOptionData, AgentStatusData } from "@generated/types/chat";

export function chatAgentStatus(
    sessionStatus: AgentStatusData["sessionStatus"],
    label: string,
    reason: string | null = null,
): AgentStatusData {
    return {
        sessionStatus,
        label,
        reason,
        isStartRefused: false,
        remedy: null,
        operation: null,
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
        chatName: null,
        unreadCount: 0,
        lastActiveAt: null,
        waitsOnYou: false,
        canEditProjects: false,
        renameUrl: "/agents/agent/rename",
        pendingRestart: [],
        scratchFolderDescription: "An empty folder of its own, in its container.",
        canDispatch: true,
        canDispatchNative: false,
        canEditDispatch: false,
        status: retired ? chatAgentStatus("retired", "Retired") : chatAgentStatus("idle", "Idle"),
        ...fields,
    };
}
