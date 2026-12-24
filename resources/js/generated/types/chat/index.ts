import { DriverMarkData, PageActionData, MenuReferenceData, Icon, RecordReaderData, ChildCardData, ChildCardBadgeData, PagePanelData, BreadcrumbData, PageComponentData, CreationFormData, ReaderSettingData, TextBlockData, UsageData, AccountLimitsData, CreationFieldData, CreationOptionData, CardPlace, MenuItemData, DialogReferenceData, FileChangeEntryData, IconStatus, DialogHeight, PageNoticeData, ProcessListData, PanelListData, ChildScreenTabData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData, ReaderStateData, PageLinkData, StateTone, BadgeData, PanelItemData, ListItemGroupData, PanelItemSettingData, PanelItemMarkData, MenuData, ReaderFieldData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderTextPartData, ReaderSectionPartData, DriverTextType } from '../core';
import { AgentStartStatus, StartStepStatus, SubagentMessageType, SubagentStatus, SubagentMessageContent } from '../agents';
import { Limit, CheckDisplayData, TriggerType, RepeatData } from '../automation';
export type AgentAccountChoiceData = {
readonly id: string,
readonly label: string,
readonly mark: DriverMarkData,
readonly driver: string,
readonly models: AgentChoiceData[],
readonly efforts: AgentChoiceData[],
readonly defaultEffort: string,
};
export type AgentChangeData = {
readonly text: string,
readonly state: AgentChangeState,
readonly mark: DriverMarkData | null,
readonly label: string | null,
readonly action: PageActionData | null,
};
export type AgentChangeEntryData = {
type: 'agent-change',
contextMenu: MenuReferenceData | null,
readonly change: AgentChangeData,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type AgentChangeState = 'queued' | 'starting' | 'ready' | 'failed';
export type AgentChoiceData = {
readonly key: string,
readonly label: string,
};
export type AgentMenuHeadingData = {
readonly icon: Icon,
readonly label: string,
readonly name: string,
readonly line: string | null,
readonly href: string | null,
};
export type AgentMessageData = {
readonly inboxId: string,
readonly recipients: ChatAuthorData[],
readonly previous: ChatReplyData | null,
readonly count: number,
readonly fileNames: string[],
readonly isLast: boolean,
};
export type AgentMessageEntryData = {
type: 'agent-message',
readonly box: AgentMessageData,
readonly href: string,
contextMenu: MenuReferenceData | null,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type AgentMessageStateData = {
readonly inboxId: string,
readonly isWorking: boolean,
readonly label: string,
};
export type AgentMessagesData = {
readonly reader: RecordReaderData,
readonly entries: ChatEntryListData,
readonly ownActorIds: string[],
};
export type AgentMessagesPage = {
agentMessages: AgentMessagesData,
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AgentStartData = {
readonly id: string,
readonly name: string,
readonly mark: DriverMarkData,
readonly status: AgentStartStatus,
readonly secondsRunning: number,
readonly line: string,
readonly steps: AgentStartStepData[],
readonly failure: AgentStartFailureData | null,
};
export type AgentStartFailureData = {
readonly reason: string,
readonly output: string | null,
readonly actions: PageActionData[],
};
export type AgentStartStepData = {
readonly key: string,
readonly label: string,
readonly status: StartStepStatus,
readonly secondsRunning: number | null,
readonly duration: string | null,
};
export type AgentStartsData = {
readonly title: string,
readonly description: string | null,
readonly starts: AgentStartData[],
};
export type AutomateMessageMenuActionData = {
readonly phrase: string,
type: string,
};
export type AutomatedMessageData = {
readonly text: string,
readonly to: string | null,
};
export type AutomationRunMomentData = {
readonly automationId: string,
readonly run: ChatAutomationRunData,
readonly component: PageComponentData,
readonly about: string,
readonly label: string,
};
export type AutomationsCard = {
automations: ChatAutomationsData,
panel: ChatPanelData,
};
export type CardSupport = {
readonly types: string[],
};
export type ChatActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ChatActivityData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly input: string,
readonly output: string | null,
readonly refusal: string | null,
};
export type ChatActivityPage = {
items: ChatActivityData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatAgentActivityData = {
readonly key: string,
readonly actorId: string,
readonly title: string,
readonly subject: string | null,
};
export type ChatAgentBarData = {
readonly restingLabel: string,
readonly agent: ChatAgentData | null,
readonly workingLabel: string,
readonly thinkingLabel: string,
readonly stop: ChatStopData | null,
readonly waitingLabel: string,
readonly waitingFor: string | null,
readonly stoppingLabel: string,
readonly isOffline: boolean,
readonly startLine: string | null,
readonly location: ProjectLocationData | null,
readonly branch: string | null,
readonly change: AgentChangeData | null,
};
export type ChatAgentChoicesData = {
readonly accounts: AgentAccountChoiceData[],
readonly account: string,
readonly model: string,
readonly effort: string,
readonly saveHref: string,
};
export type ChatAgentData = {
readonly actorId: string,
readonly name: string,
readonly mark: DriverMarkData,
readonly line: string,
readonly href: string,
readonly settings: ReaderSettingData[],
readonly choices: ChatAgentChoicesData | null,
readonly contextMenu: MenuReferenceData | null,
readonly settingsNote: string | null,
};
export type ChatAgentMarkData = {
readonly name: string,
readonly mark: DriverMarkData,
readonly status: ChatAgentStatus,
readonly line: string,
};
export type ChatAgentMenuData = {
label: string,
readonly agent: ChatAgentData,
readonly headings: AgentMenuHeadingData[],
};
export type ChatAgentStatus = 'working' | 'idle' | 'offline';
export type ChatAgentTextData = {
readonly runId: string,
readonly position: number,
readonly thought: string | null,
readonly from: number,
readonly blocks: TextBlockData[],
};
export type ChatAgentUsageData = {
readonly context: UsageData | null,
readonly accountLimits: AccountLimitsData | null,
};
export type ChatAttachmentData = {
contextMenu: MenuReferenceData | null,
readonly id: string,
readonly name: string,
readonly size: string,
readonly href: string,
readonly isImage: boolean,
};
export type ChatAuthorData = {
readonly name: string,
readonly initials: string,
readonly mark: DriverMarkData | null,
readonly isPerson: boolean,
};
export type ChatAutomationActionData = {
readonly value: string,
readonly label: string,
readonly needsText: boolean,
readonly fields: CreationFieldData[],
readonly required: string[],
};
export type ChatAutomationChoicesData = {
readonly actions: string[],
readonly speakers: ChatAutomationSpeakerData[],
};
export type ChatAutomationData = {
readonly id: string,
readonly title: string,
readonly status: string,
readonly isOn: boolean,
readonly needsSomeone: boolean,
readonly nextAt: string | null,
readonly trigger: ChatAutomationTriggerData,
readonly actionKey: string,
readonly actionLabel: string,
readonly text: string | null,
readonly version: number,
readonly limit: Limit,
readonly historyVersion: number,
readonly updateHref: string,
readonly switch: PageActionData | null,
readonly delete: PageActionData,
readonly restricted: boolean,
readonly hasReview: boolean,
readonly source: ChatAutomationPlaceData | null,
readonly destination: ChatAutomationPlaceData | null,
readonly approve: PageActionData | null,
readonly decline: PageActionData | null,
readonly recipient: string | null,
readonly madeBy: string | null,
readonly actionInput: Record<string, string>,
readonly actionDetails: Record<string, string>,
readonly check: CheckDisplayData | null,
};
export type ChatAutomationEventData = {
readonly value: string,
readonly label: string,
};
export type ChatAutomationPlaceData = {
readonly value: string,
readonly label: string,
};
export type ChatAutomationReaderData = {
readonly choices: ChatAutomationsData,
readonly automation: ChatAutomationData,
readonly chat: string,
readonly readerLabel: string,
readonly menuLabel: string,
readonly openChat: PageActionData,
readonly maker: string,
};
export type ChatAutomationRunData = {
readonly id: string,
readonly at: string,
readonly outcome: string,
readonly hasFailed: boolean,
readonly reason: string | null,
};
export type ChatAutomationSpeakerData = {
readonly value: string,
readonly label: string,
};
export type ChatAutomationTriggerData = {
readonly type: TriggerType,
readonly localTime: string | null,
readonly timezone: string | null,
readonly phrase: string | null,
readonly actorId: string | null,
readonly line: string | null,
readonly repeat: RepeatData | null,
readonly eventKey: string | null,
readonly subject: string | null,
readonly command: string | null,
readonly target: string | null,
readonly everyMinutes: number,
readonly hasDefaultName: boolean,
readonly explanation: string,
readonly shownCommand: string,
readonly secretNames: string[],
readonly targetName: string | null,
readonly runsAsAgent: boolean,
};
export type ChatAutomationsData = {
readonly items: ChatAutomationData[],
readonly actions: ChatAutomationActionData[],
readonly speakers: ChatAutomationSpeakerData[],
readonly canChange: boolean,
readonly place: string,
readonly createHref: string,
readonly destinations: ChatAutomationPlaceData[],
readonly sources: ChatAutomationPlaceData[],
readonly events: ChatAutomationEventData[],
readonly checkTargets: CreationOptionData[],
};
export type ChatCard = {
panel: ChatPanelData,
};
export type ChatCardEntryData = {
type: 'card',
readonly card: RecordCardData,
readonly panelHref: string | null,
contextMenu: MenuReferenceData | null,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type ChatCardPlacementResource = {
readonly id: string,
readonly actorId: string,
readonly cardKey: string,
readonly place: CardPlace,
};
export type ChatChoiceGroupData = {
readonly label: string,
readonly items: ChatTabData[],
};
export type ChatConversationData = {
readonly key: string,
readonly title: string,
readonly reactions: string[],
readonly messageControls: MenuItemData[],
readonly emptyText: string,
readonly composerPlaceholder: string,
readonly sendLabel: string,
readonly markDialog: DialogReferenceData,
readonly mayWrite: boolean,
};
export type ChatDockData = {
readonly chatKey: string,
readonly items: DockItemData[],
readonly label: string,
readonly closeFinished: PageActionData | null,
};
export type ChatEditedFileData = {
readonly path: string,
readonly displayPath: string,
readonly added: number,
readonly removed: number,
readonly editKey: string,
readonly editedAt: string,
readonly contextMenu: MenuReferenceData | null,
};
export type ChatEntryChangesData = {
readonly chatKey: string,
readonly items: (ChatMessageEntryData| ChatMarkEntryData| AgentChangeEntryData| ChatCardEntryData| ChatMomentEntryData| AgentMessageEntryData| SubagentMessageEntryData)[],
readonly keptIds: string[],
readonly previousPosition: string | null,
readonly changeCursor: string,
};
export type ChatEntryData = {
type: ChatEntryType,
contextMenu: MenuReferenceData | null,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type ChatEntryDirection = 'older' | 'newer' | 'around';
export type ChatEntryListData = {
readonly chatKey: string,
readonly items: (ChatMessageEntryData| ChatMarkEntryData| AgentChangeEntryData| ChatCardEntryData| ChatMomentEntryData| AgentMessageEntryData| SubagentMessageEntryData)[],
readonly previousPosition: string | null,
readonly isAtEnd: boolean,
readonly changeCursor: string,
readonly firstUnreadKey: string | null,
};
export type ChatEntryPage = {
readonly records: (undefined | undefined)[],
readonly previous: undefined | null,
readonly hasNewer: boolean,
};
export type ChatEntryType = 'message' | 'mark' | 'agent-change' | 'card' | 'moment' | 'agent-message' | 'subagent-message';
export type ChatFileEditData = {
readonly key: string,
readonly entries: FileChangeEntryData[],
};
export type ChatFileEditDetailsData = {
readonly path: string,
readonly editKey: string,
readonly edits: ChatFileEditData[],
};
export type ChatFileEditsPage = {
items: ChatEditedFileData[],
fileEditDetails?: ChatFileEditDetailsData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatLayoutData = {
readonly title: string,
readonly tabs: ChatTabData[],
readonly currentKey: string,
readonly tabsLabel: string,
readonly listHref: string,
readonly contextMenu: MenuReferenceData | null,
readonly menuSubject: string,
readonly inputLabel: string,
readonly outputLabel: string,
readonly noOutputText: string,
readonly offlineNotice: string | null,
readonly offlineCommand: string | null,
};
export type ChatListItemData = {
readonly count: number,
readonly agent: ChatAgentMarkData | null,
readonly isFavorite: boolean,
readonly favoriteHref: string,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
};
export type ChatListedProcessPage = {
process: ChatProcessData,
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatMarkDetailData = {
readonly label: string,
readonly value: string,
};
export type ChatMarkEntryData = {
type: 'mark',
contextMenu: MenuReferenceData | null,
readonly icon: Icon,
readonly details: ChatMarkDetailData[],
readonly dialogHeight: DialogHeight,
readonly isBoundary: boolean,
readonly isInline: boolean,
readonly href: string | null,
readonly groupLine: string | null,
readonly panelHref: string | null,
readonly search: ChatSearchData | null,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type ChatMarkResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly toolCallId: string | null,
readonly replyMessageId: string | null,
readonly runId: string | null,
readonly processId: string | null,
readonly type: ChatMarkType,
readonly subject: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly icon: string | null,
readonly details: ChatMarkDetailData[],
readonly owner: string | null,
readonly markKey: string | null,
readonly version: number,
readonly occurrence: string | null,
readonly preview: string | null,
readonly isInline: boolean,
readonly openedRecord: string | null,
readonly search: ChatSearchData | null,
readonly boxedInboxId: string | null,
readonly subagentMessageId: string | null,
};
export type ChatMarkType = 'working' | 'using' | 'done' | 'failed' | 'activity' | 'stopped' | 'refused' | 'record' | 'agent-messages' | 'subagent-message' | 'agent-change';
export type ChatMessageEntryData = {
type: 'message',
contextMenu: MenuReferenceData | null,
readonly html: string,
readonly textBlocks: TextBlockData[],
readonly replyTo: ChatReplyData | null,
readonly delivery: MessageDeliveryData,
readonly attachments: ChatAttachmentData[],
readonly reactions: ChatReactionData[],
readonly records: ChatMessageRecordData[],
readonly isEdited: boolean,
readonly requestsAnswer: boolean,
readonly isMissed: boolean,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type ChatMessageRecordData = {
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly href: string,
};
export type ChatMomentEntryData = {
type: 'moment',
readonly moment: RecordMomentData,
readonly href: string | null,
contextMenu: MenuReferenceData | null,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type ChatNameReply = {
readonly name: string,
};
export type ChatNewPage = {
layout: ChatLayoutData,
panel: PagePanelData,
dialogValues: string[],
form: NewChatFormData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatNotice = {
readonly text: string,
readonly command: string,
};
export type ChatPageLayout = {
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatPanelData = {
readonly key: string,
readonly emptyNotice: PageNoticeData,
readonly endedNotice: PageNoticeData | null,
};
export type ChatPanelPageLayout = {
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatPinData = {
readonly key: string,
readonly text: string,
readonly source: string,
readonly icon: Icon,
readonly href: string,
readonly authorName: string,
readonly pinnedAt: string,
readonly close: PageActionData | null,
readonly open: PageActionData | null,
};
export type ChatPinOpeningResource = {
readonly id: string,
readonly chatPinId: string,
readonly actorId: string,
readonly openedAt: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ChatPinResource | null,
};
export type ChatPinResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly text: string,
readonly destination: string,
readonly pinnedAt: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ChatPreferenceResource = {
readonly id: string,
readonly inboxId: string,
readonly actorId: string,
readonly isFavorite: boolean,
readonly pinnedPosition: number | null,
readonly tabPosition: number | null,
};
export type ChatProcessData = {
readonly reader: RecordReaderData,
readonly card: CommandCardData | null,
};
export type ChatProcessPage = {
process: ChatProcessData,
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatProcessesPage = {
processes: ProcessListData,
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatReactionData = {
readonly reaction: string,
readonly count: number,
readonly isViewers: boolean,
};
export type ChatRecordPanelPageLayout = {
record: RecordReaderData,
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatRecordsPanelPageLayout = {
items: PanelListData,
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatReplyData = {
readonly id: string,
readonly authorName: string,
readonly text: string,
readonly isByViewer: boolean,
};
export type ChatSearchData = {
readonly words: string,
readonly place: string,
readonly count: number,
readonly hits: ChatSearchHitData[],
};
export type ChatSearchHitData = {
readonly title: string,
readonly href: string | null,
};
export type ChatSection = 'favorites' | 'others';
export type ChatSettingsCard = {
settings: ChatSettingsData,
panel: ChatPanelData,
};
export type ChatSettingsData = {
readonly letsSubagentsReadOutside: boolean,
readonly isEditable: boolean,
readonly href: string,
};
export type ChatSettingsResource = {
readonly id: string,
readonly inboxId: string,
readonly letsSubagentsReadOutside: boolean,
};
export type ChatShowPage = {
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatStartData = {
readonly notice: PageNoticeData,
readonly placeholder: string,
readonly sendLabel: string,
readonly url: string,
readonly hasAccount: boolean,
readonly addAccountLabel: string,
readonly addAccountHref: string,
};
export type ChatStopData = {
readonly url: string,
readonly label: string,
readonly isRequested: boolean,
};
export type ChatSubagentActivityPage = {
subagentActivity: SubagentActivityData[],
subagent: ChatSubagentData,
subagentTabs: ChildScreenTabData[],
subagentTab: string,
subagentCalls?: SubagentCallData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatSubagentChatPage = {
subagentMessages: SubagentMessageEntryData[],
subagent: ChatSubagentData,
subagentTabs: ChildScreenTabData[],
subagentTab: string,
subagentCalls?: SubagentCallData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatSubagentData = {
readonly key: string,
readonly name: string,
readonly parentName: string | null,
readonly reader: RecordReaderData,
readonly stop: PageActionData | null,
readonly now: SubagentNowData | null,
};
export type ChatSubagentFilesPage = {
subagentFiles: ChatEditedFileData[],
fileEditDetails?: ChatFileEditDetailsData[],
subagent: ChatSubagentData,
subagentTabs: ChildScreenTabData[],
subagentTab: string,
subagentCalls?: SubagentCallData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatSubagentOverviewPage = {
subagentOverview: SubagentOverviewData,
subagent: ChatSubagentData,
subagentTabs: ChildScreenTabData[],
subagentTab: string,
subagentCalls?: SubagentCallData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatSubagentPage = {
subagentOverview: SubagentOverviewData,
subagent: ChatSubagentData,
subagentTabs: ChildScreenTabData[],
subagentTab: string,
subagentCalls?: SubagentCallData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatSubagentPageLayout = {
subagent: ChatSubagentData,
subagentTabs: ChildScreenTabData[],
subagentTab: string,
subagentCalls?: SubagentCallData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatSubagentTabPageLayout = {
subagent: ChatSubagentData,
subagentTabs: ChildScreenTabData[],
subagentTab: string,
subagentCalls?: SubagentCallData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatSubagentTerminalPage = {
subagentCommands: ChatTerminalLineData[],
subagent: ChatSubagentData,
subagentTabs: ChildScreenTabData[],
subagentTab: string,
subagentCalls?: SubagentCallData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatSwitcherData = {
readonly groups: ChatChoiceGroupData[],
readonly previousKey: string | null,
readonly chatCount: number,
readonly newChatHref: string,
readonly listHref: string,
};
export type ChatTabData = {
readonly key: string,
readonly label: string,
readonly href: string,
readonly closeUrl: string | null,
readonly moveUrl: string | null,
readonly count: number,
readonly isWaiting: boolean,
readonly displayStatus: ChatTabStatus | null,
readonly isPinned: boolean,
readonly openedRank: number,
readonly agent: ChatAgentMarkData | null,
readonly contextMenu: MenuReferenceData | null,
readonly position: number | null,
};
export type ChatTabStatus = 'waiting' | 'working' | 'idle' | 'offline';
export type ChatTerminalLineData = {
readonly key: string,
readonly prompt: ChatTerminalPrompt,
readonly text: string,
readonly output: string | null,
readonly refusal: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly isOutputLeftOut: boolean,
readonly processLabel: string | null,
};
export type ChatTerminalPage = {
items: ChatTerminalLineData[],
automationChoices: ChatAutomationChoicesData | null,
chatSwitcher?: ChatSwitcherData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatTerminalPrompt = '$' | '#' | '>';
export type ChatUsersData = {
title: string,
line: string,
closeLabel: string,
readonly users: ReaderSettingData[],
};
export type ChatsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CommandCardData = {
readonly command: string,
readonly emptyText: string,
readonly isRunning: boolean,
readonly output: string | null,
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
readonly author?: PageLinkData,
};
export type ComposerData = {
readonly keyPattern: string,
readonly names: Record<string, string>,
readonly insertion: PageComponentData | null,
};
export type ComposerPropsData = {
composer: ComposerData,
};
export type CopyMessageMenuActionData = {
type: string,
};
export type CreateChatData = {
readonly label: string,
readonly model: string,
readonly effort: string,
readonly folder: string | null,
readonly driver?: string,
};
export type CreateChatMarkData = {
readonly type: ChatMarkType,
readonly subject: string,
readonly icon?: Icon,
readonly details?: Record<string, string>,
};
export type CreateChatPinData = {
readonly text: string,
readonly destination: string,
};
export type CreateDockItemData = {
readonly record: string,
readonly state: DockItemWaitingData,
};
export type DockItemActionPair = {
readonly pin: PageActionData,
readonly close: PageActionData,
};
export type DockItemCloser = 'user' | 'agent';
export type DockItemData = {
readonly key: string,
readonly card: RecordCardData,
readonly isPinned: boolean,
readonly isFinished: boolean,
readonly pin: PageActionData,
readonly close: PageActionData,
readonly fromLabel: string,
readonly place?: DockItemPositionData,
};
export type DockItemPinData = {
readonly isPinned: boolean,
};
export type DockItemPositionData = {
readonly entryId: string,
readonly position: string,
};
export type DockItemResource = {
readonly id: string,
readonly inboxId: string,
readonly record: string,
readonly isPinned: boolean,
readonly isWaiting: boolean,
readonly shownAt: string,
readonly closedAt: string | null,
readonly version: number,
readonly createdAt: string,
readonly updatedAt: string,
};
export type DockItemWaitingData = {
readonly isWaiting: boolean,
};
export type DockRestriction = {
readonly isLimitedToMarks: boolean,
readonly markInboxIds: string[],
};
export type DockSpace = {
readonly openItems: undefined[],
};
export type EditMessageMenuActionData = {
type: string,
};
export type FileActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type FilePreviewData = {
readonly type: FilePreviewType,
readonly name: string,
readonly extension: string,
readonly text: string | null,
readonly html: string | null,
readonly language: string | null,
readonly contentHref: string | null,
readonly notice?: PageNoticeData,
};
export type FilePreviewType = 'markdown' | 'text' | 'code' | 'image' | 'pdf' | 'none' | 'too-large' | 'missing';
export type FileShowPage = {
reader: RecordReaderData,
preview?: FilePreviewData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type FileTileData = {
readonly thumbnail: FilePreviewData,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
};
export type FilesIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type FilesPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type FirstMessageData = {
readonly body: string,
readonly files: undefined[],
};
export type FloatingDockItemsPropsData = {
floatingDockItems?: DockItemData[],
};
export type MarkDialogData = {
readonly id: string,
readonly facts: ChatMarkDetailData[],
readonly component: PageComponentData | null,
readonly content: any,
readonly action: PageActionData | null,
readonly isRunning: boolean,
readonly status: string | null,
readonly webPages: WebPageData[],
readonly input: string | null,
readonly output: string | null,
};
export type MarkStep = 'request' | 'completed' | 'record' | 'manual' | 'process' | 'lifecycle';
export type MarkWriteContext = {
readonly isRunKnown: boolean,
readonly isRunUnstopped: boolean,
};
export type MarkWriter = {
readonly runSubject: string | null,
};
export type MessageBox = {
readonly newest: undefined,
readonly previous: undefined | null,
readonly count: number,
readonly memberIds: string[],
readonly isLast: boolean,
};
export type MessageDelivery = 'waiting' | 'delivered' | 'read' | 'replied';
export type MessageDeliveryData = {
readonly state: MessageDelivery,
readonly label: string,
readonly isRead: boolean,
};
export type MissedReplyData = {
readonly id: string,
readonly at: string,
readonly text: string,
};
export type NewAgentChoiceData = {
readonly key: string,
readonly label: string,
readonly emptyLabel: string,
readonly options: NewAgentOptionData[],
readonly start: string | null,
};
export type NewAgentOptionData = {
readonly value: string,
readonly label: string,
readonly driver: string | null,
readonly model: string | null,
readonly effort: string | null,
};
export type NewChatFormData = {
readonly name: string | null,
readonly projects: ProjectChoiceData[],
readonly accounts: AgentAccountChoiceData[],
readonly choices: NewAgentChoiceData[],
readonly start: NewChatStartData,
readonly startSection: NewChatStartSectionData | null,
readonly accountDialog: DialogReferenceData,
readonly sendHref: string,
};
export type NewChatStartData = {
readonly account: string | null,
readonly model: string | null,
readonly effort: string | null,
readonly project: string | null,
};
export type NewChatStartSectionData = {
readonly component: PageComponentData,
};
export type OpenChatData = {
readonly key: string,
readonly label: string,
readonly count: number,
readonly newWords: string | null,
readonly agent: ChatAgentMarkData | null,
readonly contextMenu: MenuReferenceData | null,
};
export type OpenChatMenuActionData = {
readonly chat: string | null,
type: string,
};
export type OpenChatsPropsData = {
openChats?: Record<string, OpenChatData | null>,
openConversations?: Record<string, OpenConversationData | null>,
chatChoices?: ChatSwitcherData,
};
export type OpenConversationData = {
agentBar: ChatAgentBarData,
agentStop: ChatStopData | null,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
agentMessageStates: AgentMessageStateData[],
subagentStates: SubagentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
conversation: ChatConversationData,
};
export type OpenPinMenuActionData = {
type: string,
};
export type PinDestination = {
readonly text: string,
};
export type PinSpace = {
readonly isDestinationShown: boolean,
readonly isPinnedByAgent: boolean,
readonly agentDestinations: string[],
readonly ownDestinations: string[],
};
export type ProcessMarkData = {
readonly command: string,
readonly output: string | null,
readonly emptyText: string,
readonly elapsedMs: number,
readonly exitCode: number | null,
readonly isRunning: boolean,
};
export type ProcessOutcome = 'queued' | 'starting' | 'running' | 'stopping' | 'stopped' | 'finished' | 'success' | 'failed';
export type ProjectChoiceData = {
readonly option: CreationOptionData,
readonly startCommand: string | null,
readonly folders: CreationOptionData[],
readonly createHref: string | null,
readonly menu: MenuReferenceData | null,
};
export type ProjectLocationData = {
readonly value: string,
readonly label: string,
readonly href: string,
};
export type QuoteMessageMenuActionData = {
type: string,
};
export type ReactToMessageMenuActionData = {
readonly reaction: string,
type: string,
};
export type RecordCardData = {
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
readonly author?: PageLinkData,
};
export type RecordCardStatus = 'open' | 'waiting' | 'ended';
export type RecordCardValueData = {
readonly text: string | null,
readonly elapsedMs: number | null,
readonly isCounting: boolean,
readonly phrase: string | null,
readonly tone: StateTone,
};
export type RecordMomentData = {
readonly component: PageComponentData,
readonly about: string,
readonly label: string,
};
export type ReplyToChatMarkData = {
readonly body: string,
};
export type ReplyToMessageMenuActionData = {
type: string,
};
export type SealedContent = {
readonly binding: undefined,
readonly snapshot: string | null,
};
export type SealedMarkData = {
readonly binding: string[],
readonly payload: Record<string, any>,
};
export type SessionMarkData = {
readonly hook: string | null,
readonly file: string | null,
};
export type SetChatTabPinActionData = {
readonly page: PageActionData,
readonly isPinned: boolean,
type: string,
};
export type SetExpandedMenuActionData = {
readonly subject: string,
readonly isExpanded: boolean,
type: string,
};
export type ShowInWindowMenuActionData = {
type: string,
};
export type ShownDestination = {
readonly source: string,
readonly icon: Icon,
readonly href: string,
};
export type StartChatData = {
readonly title: string,
readonly message: string,
readonly model?: string,
readonly effort?: string,
readonly project?: string,
readonly profile?: string,
};
export type SubagentActivityData = {
readonly key: string,
readonly icon: Icon,
readonly words: string,
readonly isRawCommand: boolean,
readonly names: string[],
readonly opensToCall: boolean,
readonly failure: string | null,
readonly startedAt: string,
readonly finishedAt: string | null,
};
export type SubagentCallData = {
readonly key: string,
readonly input: string,
readonly output: string | null,
readonly command: ChatTerminalLineData | null,
readonly refusal: string | null,
};
export type SubagentLogLine = {
readonly key: string,
readonly record: undefined,
readonly recordLabel: string,
readonly text: string,
readonly isImportant: boolean,
readonly writtenAt: string,
};
export type SubagentLogLineData = {
readonly key: string,
readonly recordLabel: string,
readonly href: string | null,
readonly text: string,
readonly isImportant: boolean,
readonly writtenAt: string,
};
export type SubagentMessageData = {
readonly agentId: string,
readonly name: string,
readonly parent: ChatAuthorData,
readonly badge: BadgeData | null,
readonly type: SubagentMessageType,
readonly isBySubagent: boolean,
readonly title: string | null,
readonly mark: DriverMarkData | null,
readonly changes: string | null,
readonly state: SubagentStateData | null,
};
export type SubagentMessageEntryData = {
type: 'subagent-message',
readonly html: string,
readonly textBlocks: TextBlockData[],
readonly message: SubagentMessageData,
readonly requestsAnswer: boolean,
readonly href: string,
contextMenu: MenuReferenceData | null,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type SubagentNowData = {
readonly status: SubagentStatus,
readonly label: string,
readonly line: string | null,
readonly text: string | null,
readonly runningSince: string | null,
};
export type SubagentOverviewData = {
readonly reportHtml: string | null,
readonly work: string | null,
readonly records: PanelItemData[],
readonly log: SubagentLogLineData[],
readonly activity: SubagentActivityData[],
};
export type SubagentPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly settings: PanelItemSettingData[],
readonly number: number | null,
readonly mark: PanelItemMarkData | null,
readonly aside: string | null,
readonly noteLine: string | null,
readonly version: string | null,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
};
export type SubagentReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly textBlocks: TextBlockData[],
readonly sections: ReaderSectionData[],
readonly factSections: ReaderSectionData[],
readonly notices: ReaderNoticeData[],
readonly outline?: ReaderOutlineData,
readonly emptyText?: string,
readonly foldedFacts?: string,
readonly iconStatus?: IconStatus,
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
readonly badge: BadgeData | null,
};
export type SubagentStateData = {
readonly agentId: string,
readonly status: SubagentStatus,
readonly label: string,
readonly facts: string,
readonly title: string | null,
readonly workingSince: string | null,
readonly menu: MenuReferenceData,
readonly isDismissed: boolean,
};
export type SubagentTalk = {
readonly content: SubagentMessageContent,
readonly subagent: undefined,
readonly state: SubagentStateData | null,
};
export type SubagentsCard = {
items: PanelListData,
panel: ChatPanelData,
};
export type UndockItemData = {
readonly version?: number,
readonly closer: DockItemCloser,
};
export type UndockItemsData = {
readonly versions: Record<string, number>,
};
export type UpdateChatMarkData = {
readonly label: string,
readonly value: string,
readonly search?: ChatSearchData,
};
export type UpdateDockItemData = {
readonly version: number,
readonly state: DockItemPinData,
};
export type WebPageData = {
readonly title: string,
readonly url: string,
readonly site: string,
};
export type WrittenTextData = {
readonly runId: string,
readonly type: DriverTextType,
readonly position: number,
readonly words: string,
readonly previousReplies: string[],
};
