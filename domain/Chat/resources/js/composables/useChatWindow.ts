import { router, useProp } from "@inertiajs/vue3";
import type { RunningCommandData } from "@shared/runningCommands";
import type { AgentLogLineData, ChatMembersData, ConversationHeaderData } from "@generated/types/chat";
import { computed } from "vue";

/**
 * The shown chat as the pane draws it: its header with the members, unread count, running command and diagnostics
 * the chat's own props answered.
 */
export type ChatConversation = ChatMembersData & {
    inboxId: string;
    label: string;
    agentId: string | null;
    sessionId: string | null;
    viewer: string;
    unreadCount: number;
    runningCommand?: RunningCommandData;
    debugLines: AgentLogLineData[];
};

export type ChatWindow = ConversationHeaderData & { conversation?: ChatConversation };

/**
 * The top-level props one chat's parts are read from; a page with two chats gives each chat its own names.
 */
export type ChatPropNames = { members: string; unreadCount: string; runningCommand: string; debugLines: string };

export const chatPageProps: ChatPropNames = {
    members: "members",
    unreadCount: "unreadCount",
    runningCommand: "runningCommand",
    debugLines: "debugLines",
};

/**
 * Puts one chat's header and its separately read props together, so a change to one prop leaves the others where they
 * are.
 */
export function useChatWindow(header: () => ConversationHeaderData | undefined, names: ChatPropNames = chatPageProps) {
    const { value: members } = useProp<ChatMembersData | null | undefined>(names.members);
    const { value: unreadCount } = useProp<number | null | undefined>(names.unreadCount);
    const { value: runningCommand } = useProp<RunningCommandData | null | undefined>(names.runningCommand);
    const { value: debugLines } = useProp<AgentLogLineData[] | undefined>(names.debugLines);

    function shownConversation(shown: ConversationHeaderData): ChatConversation | undefined {
        const inChat = members.value;
        const unread = unreadCount.value;

        if (shown.selectedInboxId === undefined || shown.label === null || shown.viewer === null) return undefined;
        if (inChat === null || inChat === undefined || unread === null || unread === undefined) return undefined;

        return {
            inboxId: shown.selectedInboxId,
            label: shown.label,
            agentId: shown.selectedAgentId ?? null,
            sessionId: shown.sessionId,
            viewer: shown.viewer,
            participants: inChat.participants,
            canEditParticipants: inChat.canEditParticipants,
            capabilities: inChat.capabilities,
            unreadCount: unread,
            runningCommand: runningCommand.value ?? undefined,
            debugLines: debugLines.value ?? [],
        };
    }

    // A new object per answer, so the pane's watches hear every read.
    const chat = computed<ChatWindow | undefined>(() => {
        const shown = header();

        return shown === undefined ? undefined : { ...shown, conversation: shownConversation(shown) };
    });
    const canShowDiagnostics = computed(() => debugLines.value === undefined && chat.value?.conversation !== undefined);

    function showDiagnostics(): void {
        router.reload({ only: [names.debugLines] });
    }

    return { chat, canShowDiagnostics, showDiagnostics };
}
