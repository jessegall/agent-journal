import { AgentToolCallsData, AgentToolCallDetailData } from '../web';
import { AgentSheetData, AgentRunFacts, AgentPageTargetData, PageComponentData, ListPageLayoutData, ProfileResource, ProjectChoiceData, SessionActivityStatus, DispatchSetting, StatusActionType, AgentPresence, AgentAction, RestartSetting, AgentProjectResource, UploadResource, RunningCommandData } from '../core';
import { AgentRecordListData, AgentItemPageData } from '../agents';
import { AccountListData, SignInReceiptData } from '../accounts';
import { OutputStream } from '../processes';
import { DockCardEnvelope } from '../shared';
import { RecordMenuTargetData } from '../shell';
export type ActivityMarkResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
readonly type: ActivityMarkType | null,
readonly subject: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ActivityMarkType = 'skill_read' | 'memory_saved' | 'memory_revised' | 'memory_weighed';
export type AgentActivitySheetPage = {
activity: AgentToolCallsData,
toolCall?: AgentToolCallDetailData,
tab: string,
sheet: AgentSheetData | null,
facts: AgentRunFacts,
target: AgentPageTargetData,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type AgentChatsPage = {
list: AgentRecordListData,
records: AgentItemPageData,
target: AgentPageTargetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type AgentChoiceScopeData = {
readonly viewer: string,
readonly search: string,
readonly filter: string,
readonly showsRetired: boolean,
};
export type AgentDispatchInput = {
readonly agentId: string,
readonly setting: DispatchSetting,
readonly isEnabled: boolean,
};
export type AgentInput = {
readonly agentId: string,
};
export type AgentLogLineData = {
readonly id: string,
readonly at: string,
readonly type: AgentLogLineType,
readonly title: string,
readonly detail: string,
readonly isFailure: boolean,
readonly reason: string | null,
readonly evidence: string | null,
readonly retryAt: string | null,
};
export type AgentLogLineType = 'start-asked' | 'start-refused' | 'start-ended' | 'process-started' | 'process-ended' | 'process-failed' | 'turn-requested' | 'turn-request-failed' | 'turn-opened' | 'turn-failed' | 'turn-interrupted' | 'retrying' | 'abandoned';
export type AgentOptionData = {
readonly id: string,
readonly name: string,
readonly profileKey: string,
readonly isRetired: boolean,
readonly presence: AgentPresence,
readonly presenceLabel: string,
readonly sessionId: string | null,
readonly actions: AgentAction[],
readonly status: AgentStatusData,
readonly sessionDriver: string | null,
readonly sessionDriverLabel: string | null,
readonly sessionModel: string | null,
readonly sessionEffort: string | null,
readonly inboxId: string | null,
readonly unreadCount: number,
readonly lastActiveAt: string | null,
readonly waitsOnYou: boolean,
readonly scratchFolderDescription: string,
readonly canDispatch: boolean,
readonly canDispatchNative: boolean,
readonly canEditDispatch: boolean,
readonly canEditProjects: boolean,
readonly pendingRestart: RestartSetting[],
};
export type AgentPageCursorData = {
readonly afterAgentId: string,
readonly afterActiveAt: string | null,
};
export type AgentPageData = {
readonly agents: AgentOptionData[],
readonly next?: AgentPageCursorData,
readonly status?: ScrollReadStatus,
readonly scope?: AgentChoiceScopeData,
readonly requestId?: number,
};
export type AgentProjectsData = {
readonly agentId: string,
readonly revision: number,
readonly assigned: AgentProjectResource[],
readonly choices: ProjectChoiceData[],
readonly isTerminal: boolean,
readonly terminalPath: string | null,
};
export type AgentStatusData = {
readonly sessionStatus: SessionActivityStatus,
readonly isStartRefused: boolean,
readonly label: string,
readonly reason: string | null,
readonly remedy: string | null,
readonly operation: StatusOperationData | null,
readonly commandOutcome: string | null,
readonly observationAgeSeconds: number | null,
readonly actions: StatusActionData[],
readonly isProcessConfirmed: boolean,
};
export type AgentTerminalData = {
readonly agentName: string,
readonly commands: TerminalCommandData[],
};
export type AgentTerminalSheetPage = {
terminal: AgentTerminalData,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
tab: string,
sheet: AgentSheetData | null,
facts: AgentRunFacts,
target: AgentPageTargetData,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type AuthorType = 'agent' | 'user';
export type CardWidth = 'fitted' | 'full';
export type ChatActivityPage = {
activity: AgentToolCallsData,
toolCall?: AgentToolCallDetailData,
target: ChatPageTargetData,
panel: ChatPanelData | null,
scriptEditorChat?: ScriptEditorChatData | null,
readonly chat: ChatWindowData,
readonly subagents: SubagentsData,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
title?: string | null,
};
export type ChatCandidatesData = {
readonly candidates: ParticipantData[],
};
export type ChatCapabilitiesData = {
readonly canAdd: boolean,
readonly canRemove: boolean,
readonly canTransfer: boolean,
readonly canLeave: boolean,
readonly canClose: boolean,
};
export type ChatData = {
readonly selectedAgents: AgentOptionData[],
readonly selectedAgentId?: string,
readonly conversation?: ConversationData,
readonly chats: ChatSummaryData[],
readonly canCreateChats: boolean,
readonly selectedInboxId?: string,
readonly addAccountAddress?: string,
};
export type ChatEntryData = {
readonly id: string,
readonly type: ChatMessageType,
readonly groupNumber: number,
readonly author: string,
readonly authorType: AuthorType,
readonly authorLabel: string | null,
readonly createdAt: string,
readonly message?: MessageEntryData,
readonly question?: QuestionEntryData,
readonly event?: DockCardEnvelope,
};
export type ChatInput = {
readonly inboxId: string,
};
export type ChatItemsPageData = {
readonly entries: ChatEntryData[],
readonly hasOlder: boolean,
readonly status?: ScrollReadStatus,
readonly scope?: string,
readonly requestId?: number,
readonly hasNewer: boolean,
};
export type ChatMessageResource = {
readonly id: string,
readonly inboxId: string,
readonly sourceType: string,
readonly sourceId: string,
readonly type: ChatMessageType,
readonly groupNumber: number,
readonly authorType: string,
readonly authorId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ChatMessageType = 'message' | 'reaction' | 'question' | 'event';
export type ChatPage = {
panel: ChatPanelData | null,
scriptEditorChat?: ScriptEditorChatData | null,
readonly chat: ChatWindowData,
readonly subagents: SubagentsData,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
title?: string | null,
};
export type ChatPageTargetData = {
readonly id: string,
readonly name: string,
};
export type ChatPanelData = {
readonly key: string,
readonly agentId: string,
readonly label: string,
readonly component: PageComponentData,
};
export type ChatScrollScopeData = {
readonly slot: string,
readonly inboxId: string,
readonly binding: string | null,
readonly record: string | null,
readonly token: string,
readonly history: string,
readonly review: string,
readonly before: string,
readonly dock: string,
readonly dockAfter: string,
};
export type ChatScrollScopesData = {
readonly registration: number,
readonly scopes: ChatScrollScopeData[],
readonly terminals: TerminalScrollScopeData[],
};
export type ChatSummaryData = {
readonly inboxId: string,
readonly label: string,
readonly unread: number,
};
export type ChatTerminalPage = {
terminal: AgentTerminalData,
target: ChatPageTargetData,
panel: ChatPanelData | null,
scriptEditorChat?: ScriptEditorChatData | null,
readonly chat: ChatWindowData,
readonly subagents: SubagentsData,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
title?: string | null,
};
export type ChatWindowData = {
readonly selectedAgents: AgentOptionData[],
readonly selectedAgentId?: string,
readonly conversation?: ConversationData,
readonly chats: ChatSummaryData[],
readonly canCreateChats: boolean,
readonly selectedInboxId?: string,
readonly addAccountAddress?: string,
};
export type ConsoleStream = 'stdout' | 'stderr' | 'combined';
export type ConversationData = {
readonly inboxId: string,
readonly label: string,
readonly agentId: string | null,
readonly sessionId: string | null,
readonly viewer: string,
readonly participants: ParticipantData[],
readonly canEditParticipants: boolean,
readonly capabilities: ChatCapabilitiesData,
readonly unreadCount: number,
readonly runningCommand?: RunningCommandData,
readonly debugLines: AgentLogLineData[],
};
export type CreateGroupInput = {
readonly title: string,
readonly userIds: string[],
};
export type DeliveryStatus = 'sent' | 'arrived' | 'read' | 'failed';
export type DockEntryResource = {
readonly id: string,
readonly projectId: string | null,
readonly inboxId: string,
readonly dockableType: string,
readonly dockableId: string,
readonly presentation: string,
readonly assignedByType: string,
readonly assignedById: string,
readonly assignedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type DockOutcome = 'added' | 'present' | 'removed' | 'unavailable';
export type DockPageData = {
readonly cards: (DockCardEnvelope | OversizedDockCardData)[],
readonly more: string,
readonly hasMore: boolean,
readonly status?: ScrollReadStatus,
readonly scope?: string,
readonly requestId?: number,
};
export type DockReplyData = {
readonly outcome: DockOutcome,
readonly entryId: string | null,
};
export type DockedStatus = 'shown' | 'unavailable';
export type EarlierOutputData = {
readonly runId: string,
readonly segmentId: string,
readonly streams: OutputStream[],
readonly before: number,
};
export type ElementType = 'stack' | 'row' | 'group' | 'disclosure' | 'subtitle' | 'state-label' | 'counted-progress' | 'indeterminate-progress' | 'duration' | 'console-output' | 'messages-excerpt' | 'button' | 'rich-text';
export type FoldedChatsInput = {
readonly agentIds: string[],
};
export type LaterOutputData = {
readonly runId: string,
readonly segmentId: string,
readonly starts: StreamPositionData[],
};
export type MarkPosition = 'line' | 'docked';
export type MarkSubjectType = 'skill';
export type MessageEntryData = {
readonly id: string,
readonly number: number,
readonly body: string,
readonly bodyHtml: string,
readonly targetMessageId: string | null,
readonly targetNumber: number | null,
readonly isReadByViewer: boolean,
readonly delivery: DeliveryStatus,
readonly deliveryFailure: string | null,
readonly driverKey: string | null,
readonly attachments: UploadResource[],
readonly contextMenu?: RecordMenuTargetData,
};
export type MessageInput = {
readonly body: string,
readonly inboxId: string,
readonly agent: string | null,
readonly expectedSessionId: string | null,
readonly targetMessageNumber: number | null,
readonly attachments: File[],
readonly editorSaveVersion: number | null,
};
export type MessagePinResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
readonly inboxId: string,
readonly messageId: string,
readonly pinnedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type NewChatPage = {
suggestedName: string,
readonly profiles: ProfileResource[],
readonly defaultProfileKey: string,
readonly projectChoices: ProjectChoiceData[],
readonly startProjectId: string | null,
readonly chat: ChatWindowData,
readonly addAccountForm?: AccountListData,
readonly signInReceipt: SignInReceiptData | null,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
title?: string | null,
};
export type OutputBlockData = {
readonly stream: OutputStream,
readonly lines: string[],
readonly isLastLineOpen: boolean,
};
export type OversizedDockCardData = {
readonly entryId: string,
readonly type: 'oversized',
};
export type ParticipantData = {
readonly actor: string,
readonly label: string,
readonly driver: string | null,
};
export type ParticipantInput = {
readonly inboxId: string,
readonly participant: string,
};
export type QuestionEntryData = {
readonly id: string,
readonly text: string,
readonly type: string,
readonly options: string[],
readonly target: string,
readonly answer: string | null,
readonly canAnswer: boolean,
};
export type ReactInput = {
readonly inboxId: string,
readonly messageId: string,
readonly emoji: string,
};
export type ReadShownInput = {
readonly inboxId: string,
readonly messageIds: string[],
readonly agent: string | null,
};
export type RunPresentation = 'starting' | 'running' | 'finished' | 'stopped' | 'failed' | 'lost';
export type ScriptEditorChatData = {
readonly startAddress: string,
readonly replaceAddress: string | null,
readonly removeAddress: string | null,
readonly isStopped: boolean,
readonly chat?: ChatData,
readonly position: string | null,
};
export type ScrollReadFailureData = {
readonly status: ScrollReadStatus,
readonly requestId: number,
};
export type ScrollReadStatus = 'ready' | 'expired' | 'refused';
export type StartPairInput = {
readonly agentId: string,
};
export type StateMark = 'busy' | 'done' | 'failed';
export type StatusActionData = {
readonly type: StatusActionType,
readonly label: string,
};
export type StatusOperationData = {
readonly id: string,
readonly type: string,
readonly stage: string,
readonly version: number,
};
export type StreamPositionData = {
readonly stream: OutputStream,
readonly byte: number,
};
export type SubagentData = {
readonly id: string,
readonly name: string,
readonly status: AgentStatusData,
readonly sessionDriver: string | null,
readonly childCount: number,
};
export type SubagentsData = {
readonly children: SubagentData[],
};
export type TerminalCommandData = {
readonly runId: string,
readonly line: string,
readonly isRunning: boolean,
readonly exitCode: number | null,
readonly startedAt: string | null,
};
export type TerminalDirection = 'earlier' | 'later';
export type TerminalFragmentData = {
readonly fragmentId: string,
readonly stream: OutputStream,
readonly startByte: number,
readonly endByte: number,
readonly bytesBase64: string,
};
export type TerminalLinesPageData = {
readonly status: ScrollReadStatus,
readonly requestId: number,
readonly scope: string,
readonly segmentId: string | null,
readonly fragments: TerminalFragmentData[],
readonly starts: StreamPositionData[],
readonly ends: StreamPositionData[],
readonly earlier: string | null,
readonly later: string | null,
};
export type TerminalOutputData = {
readonly runId: string,
readonly blocks: OutputBlockData[],
readonly stream: ConsoleStream,
readonly earlier: EarlierOutputData | null,
readonly later: LaterOutputData | null,
};
export type TerminalScrollScopeData = {
readonly slot: string,
readonly runId: string,
readonly token: string,
readonly output: string,
readonly position: string,
readonly status: string,
};
export type TerminalSelectorData = {
readonly runId: string,
readonly piece: number | null,
readonly stream: OutputStream | null,
readonly segmentId: string | null,
};
export type TerminalStatusData = {
readonly status: ScrollReadStatus,
readonly segmentId: string | null,
readonly isFinished: boolean,
readonly isIncomplete: boolean,
readonly isDrained: boolean,
readonly ends: StreamPositionData[],
};
export type UndockInput = {
readonly inboxId: string,
readonly entryId: string,
readonly type: string,
readonly id: string,
};
