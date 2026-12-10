import { InboxMemberResource, InboxMemberSetResource, MessageResource, UploadResource, InboxResource, RunningCommandData, AgentSheetData, AgentRunFactList, AgentHeaderData, PageActionSetData, PageComponentData, ListResultsData, ListFrameData, ListFiltersData, StartableProfileData, ProjectChoiceData, SessionActivityStatus, DispatchSetting, AgentPresence, RestartSetting, AgentProjectResource, TurnThinkingStatus } from '../core';
import { AgentToolCallsData, AgentToolCallDetailData } from '../web';
import { AgentRecordListData, AgentItemPageData } from '../agents';
import { AccountListData, SignInReceiptData } from '../accounts';
import { OutputStream } from '../processes';
import { RecordMenuTargetData } from '../shell';
export type ActivityMarkResource = {
readonly id: string,
readonly type: ActivityMarkType | null,
readonly subject: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly chat?: ChatResource,
actorType: string,
actorId: string,
};
export type ActivityMarkType = 'skill_read' | 'memory_saved' | 'memory_revised' | 'memory_weighed';
export type AgentAction = 'stop';
export type AgentActivitySheetPage = {
activity: AgentToolCallsData,
toolCall?: AgentToolCallDetailData,
tab: string,
sheet: AgentSheetData | null,
facts: AgentRunFactList,
agent: AgentHeaderData,
liveSessionId: string | null,
actions: PageActionSetData,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AgentChatsPage = {
list: AgentRecordListData,
records: AgentItemPageData,
agent: AgentHeaderData,
liveSessionId: string | null,
actions: PageActionSetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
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
readonly actions: AgentAction[],
readonly status: AgentStatusData,
readonly sessionDriver: string | null,
readonly inboxId: string | null,
readonly unreadCount: number,
readonly lastActiveAt: string | null,
readonly waitsOnYou: boolean,
readonly scratchFolderDescription: string,
readonly canDispatch: boolean,
readonly canDispatchNative: boolean,
readonly canEditDispatch: boolean,
readonly canEditProjects: boolean,
readonly renameUrl: string,
readonly pendingRestart: RestartSetting[],
readonly chatName: string | null,
sessionId: string | null,
sessionDriverLabel: string | null,
sessionModel: string | null,
sessionEffort: string | null,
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
readonly terminalHost: string | null,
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
facts: AgentRunFactList,
agent: AgentHeaderData,
liveSessionId: string | null,
actions: PageActionSetData,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type Alignment = 'start' | 'center' | 'end' | 'between';
export type AuthorType = 'agent' | 'user';
export type ButtonNode = {type: 'button'; key: string; label: string; emphasis: 'primary' | 'secondary' | 'quiet'; target: DockLink | null};
export type CardWidth = 'fitted' | 'full';
export type ChatActivityPage = {
activity: AgentToolCallsData,
toolCall?: AgentToolCallDetailData,
target: ChatPageTargetData,
panel: ChatPanelData | null,
readonly conversation: ConversationHeaderData,
readonly members: ChatMembersData | null,
readonly unreadCount: number | null,
readonly runningCommand: RunningCommandData | null,
readonly debugLines?: AgentLogLineData[],
readonly subagents: SubagentsData,
readonly thinking: TurnThinkingData[],
readonly latestChatMessageId: string | null,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
title?: string | null,
};
export type ChatCapabilitiesData = {
readonly canAdd: boolean,
readonly canRemove: boolean,
readonly canTransfer: boolean,
readonly canLeave: boolean,
readonly canClose: boolean,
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
export type ChatMembersData = {
readonly participants: ParticipantData[],
readonly canEditParticipants: boolean,
readonly capabilities: ChatCapabilitiesData,
};
export type ChatMessageResource = {
readonly inboxId: string,
readonly sourceType: string,
readonly sourceId: string,
readonly type: ChatMessageType,
readonly groupNumber: number,
readonly inbox?: InboxResource,
authorType: string,
authorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ChatMessageType = 'message' | 'reaction' | 'question' | 'event';
export type ChatPage = {
panel: ChatPanelData | null,
readonly conversation: ConversationHeaderData,
readonly members: ChatMembersData | null,
readonly unreadCount: number | null,
readonly runningCommand: RunningCommandData | null,
readonly debugLines?: AgentLogLineData[],
readonly subagents: SubagentsData,
readonly thinking: TurnThinkingData[],
readonly latestChatMessageId: string | null,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
title?: string | null,
};
export type ChatPageData = 'chatMessages';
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
export type ChatResource = {
readonly id: string,
readonly name: string | null,
readonly label: string,
readonly forwardsMembers: boolean,
readonly lastMessageNumber: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly activeMembers: InboxMemberResource[],
readonly memberSet?: InboxMemberSetResource,
readonly members: InboxMemberResource[],
readonly messages: MessageResource[],
readonly uploads: UploadResource[],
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
export type ChatTerminalPage = {
terminal: AgentTerminalData,
target: ChatPageTargetData,
panel: ChatPanelData | null,
readonly conversation: ConversationHeaderData,
readonly members: ChatMembersData | null,
readonly unreadCount: number | null,
readonly runningCommand: RunningCommandData | null,
readonly debugLines?: AgentLogLineData[],
readonly subagents: SubagentsData,
readonly thinking: TurnThinkingData[],
readonly latestChatMessageId: string | null,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
title?: string | null,
};
export type ConsoleOutputNode = {type: 'console-output'; key: string; stream: 'stdout' | 'stderr' | 'combined'; selector: {runId: string; piece: number | null; segmentId: string | null; stream: 'stdout' | 'stderr' | 'merged' | null}; open: DockLink | null};
export type ConsoleStream = 'stdout' | 'stderr' | 'combined';
export type ConversationHeaderData = {
readonly selectedAgents: AgentOptionData[],
readonly selectedInboxId?: string,
readonly selectedAgentId?: string,
readonly sessionId: string | null,
readonly label: string | null,
readonly viewer: string | null,
readonly canCreateChats: boolean,
readonly addAccountAddress?: string,
};
export type CountedProgressNode = {type: 'counted-progress'; key: string; completed: number; total: number};
export type CreateGroupInput = {
readonly title: string,
readonly userIds: string[],
};
export type DeliveryStatus = 'sent' | 'arrived' | 'read' | 'failed';
export type DisclosureNode = {type: 'disclosure'; key: string; title: string; initial: 'open' | 'closed'; children: DockNode[]};
export type DisclosureStatus = 'open' | 'closed';
export type DockCardEnvelope = {version: 1; entryId: string; source: {type: string; id: string}; accessibleName: string; header: DockHeader; open: DockLink | null; root: DockNode | null};
export type DockEntryResource = {
readonly id: string,
readonly chatId: string,
readonly dockableType: string,
readonly dockableId: string,
readonly presentation: string,
readonly assignedByType: string,
readonly assignedById: string,
readonly assignedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly chat?: ChatResource,
};
export type DockHeader = {title: string; value: string; icon: DockIcon; state: StateLabelNode | null; details: DockNode[]; width: CardWidth};
export type DockIcon = 'home' | 'speech' | 'plan' | 'todos' | 'rules' | 'document' | 'report' | 'command' | 'page' | 'sidebar-collapse' | 'sidebar-expand' | 'sign-out' | 'keyboard' | 'activity' | 'accounts' | 'connections' | 'sequence' | 'clock' | 'settings' | 'agents' | 'profiles' | 'skill' | 'folder' | 'github' | 'laptop' | 'file' | 'term' | 'refresh' | 'start' | 'arrow' | 'back' | 'plus' | 'tick' | 'memory' | 'chip' | 'bolt' | 'minimize' | 'records';
export type DockLink = {page: string; href: string};
export type DockNode = StackNode | RowNode | GroupNode | DisclosureNode | SubtitleNode | StateLabelNode | CountedProgressNode | IndeterminateProgressNode | DurationNode | ConsoleOutputNode | MessagesExcerptNode | ButtonNode | RichTextNode;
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
export type DurationNode = {type: 'duration'; key: string; startedAt: string; finishedAt: string | null};
export type ElementType = 'stack' | 'row' | 'group' | 'disclosure' | 'subtitle' | 'state-label' | 'counted-progress' | 'indeterminate-progress' | 'duration' | 'console-output' | 'messages-excerpt' | 'button' | 'rich-text';
export type Emphasis = 'primary' | 'secondary' | 'quiet';
export type GroupNode = {type: 'group'; key: string; label: string; children: DockNode[]};
export type IndeterminateProgressNode = {type: 'indeterminate-progress'; key: string; label: string};
export type MarkPosition = 'line' | 'docked';
export type MarkSubjectType = 'skill';
export type MessageEntryData = {
readonly id: string,
readonly number: number,
readonly body: string,
readonly bodyHtml: string,
readonly isReadByViewer: boolean,
readonly delivery: DeliveryStatus,
readonly deliveryFailure: string | null,
readonly driverKey: string | null,
readonly attachments: UploadResource[],
readonly target?: MessageTargetData,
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
readonly inboxId: string,
readonly messageId: string,
readonly pinnedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly chat?: ChatResource,
readonly message?: MessageResource,
actorType: string,
actorId: string,
};
export type MessageTargetData = {
readonly id: string,
readonly number: number,
};
export type MessagesExcerptNode = {type: 'messages-excerpt'; key: string; messages: {speaker: string; sentAt: string; preview: string}[]; open: DockLink | null};
export type NewChatPage = {
readonly profiles: StartableProfileData[],
readonly defaultProfileKey: string,
readonly projectChoices: ProjectChoiceData[],
readonly startProjectId: string | null,
readonly conversation: ConversationHeaderData,
readonly members: ChatMembersData | null,
readonly unreadCount: number | null,
readonly runningCommand: RunningCommandData | null,
readonly debugLines?: AgentLogLineData[],
readonly suggestedName: string,
readonly addAccountForm?: AccountListData,
readonly signInReceipt: SignInReceiptData | null,
agentChoices?: AgentPageData | ScrollReadFailureData,
chatTabAgents?: AgentOptionData[],
chatScrollScopes: ChatScrollScopesData,
title?: string | null,
};
export type NumberedName = 'Agent' | 'Chat';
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
export type ReactToMessageInput = {
readonly inboxId: string,
readonly messageId: string,
readonly emoji: string,
};
export type ReadShownInput = {
readonly inboxId: string,
readonly messageIds: string[],
readonly agent: string | null,
};
export type RichTextNode = {type: 'rich-text'; key: string; html: string};
export type RowNode = {type: 'row'; key: string; alignment: 'start' | 'center' | 'end' | 'between'; children: DockNode[]};
export type RunPresentation = 'starting' | 'running' | 'finished' | 'stopped' | 'failed' | 'lost';
export type ScriptEditorChatData = {
readonly startAddress: string,
readonly replaceAddress: string | null,
readonly removeAddress: string | null,
readonly isStopped: boolean,
readonly position: string | null,
};
export type ScrollReadFailureData = {
readonly status: ScrollReadStatus,
readonly requestId: number,
};
export type ScrollReadStatus = 'ready' | 'expired' | 'refused';
export type StackNode = {type: 'stack'; key: string; children: DockNode[]};
export type StartPairInput = {
readonly agentId: string,
};
export type StateLabelNode = {type: 'state-label'; key: string; text: string; tone: 'neutral' | 'good' | 'warn' | 'danger' | 'note' | 'muted'; mark: 'busy' | 'done' | 'failed' | null};
export type StateMark = 'busy' | 'done' | 'failed';
export type StatusActionData = {
readonly type: StatusActionType,
readonly label: string,
};
export type StatusActionType = 'retry' | 'switch' | 'check-status' | 'sign-in' | 'dismiss' | 'cancel-start' | 'recheck-switch' | 'stop' | 'interrupt' | 'retry-provider-session' | 'new-provider-session';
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
export type SubtitleNode = {type: 'subtitle'; key: string; text: string};
export type TerminalCommandData = {
readonly runId: string,
readonly line: string,
readonly isRunning: boolean,
readonly exitCode: number | null,
readonly startedAt: string | null,
};
export type TerminalDirection = 'older' | 'later';
export type TerminalFragmentData = {
readonly fragmentKey: string,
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
readonly older: string | null,
readonly later: string | null,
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
export type TurnThinkingData = {
readonly agentId: string,
readonly turnId: string,
readonly revision: number,
readonly text: string,
readonly isTruncated: boolean,
readonly status: TurnThinkingStatus,
};
export type UndockInput = {
readonly inboxId: string,
readonly entryId: string,
readonly type: string,
readonly id: string,
};
