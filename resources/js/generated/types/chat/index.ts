import { PageActionData, DriverMarkData, MenuReferenceData, Icon, RecordReaderData, ChildCardData, ChildCardBadgeData, PagePanelData, BreadcrumbData, TextBlockData, CreationFormData, ReaderSettingData, UsageData, AccountLimitsData, CardPlace, PageComponentData, JournalData, MenuItemData, DialogReferenceData, FileChangeEntryData, GitMoveType, IconStatus, ListFactsData, DialogHeight, PageNoticeData, ProcessListData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, PanelListData, ShareSectionData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, ReaderStateData, PageLinkData, ElsewhereCardData, TerminalProgramData, CreationOptionData, StateTone, ProcessMemoryData, ProcessProgressData, ChildScreenTabData, PanelItemData, ListItemGroupData, PanelItemMarkData, PanelItemFocusData, MenuData, ReaderFieldData, ReaderPillData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, BadgeData } from '../core';
import { AgentStartStatus, AgentWaitData, StartStepStatus, AgentSwitchesData, WorkStatus, WorkMessageContent, WorkMessageType } from '../agents';
export type AgentAccessLineData = {
readonly title: string,
readonly line: string,
readonly action: PageActionData | null,
};
export type AgentAccountChoiceData = {
readonly id: string,
readonly label: string,
readonly mark: DriverMarkData,
readonly driver: string,
readonly models: AgentChoiceData[],
readonly efforts: AgentChoiceData[],
readonly defaultEffort: string,
readonly usage: string | null,
readonly note: string | null,
};
export type AgentChangeData = {
readonly text: string,
readonly state: AgentChangeState,
readonly mark: DriverMarkData | null,
readonly label: string | null,
readonly action: PageActionData | null,
readonly usedUpUntil: string | null,
readonly reportedRecord: string | null,
readonly reporter: string | null,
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
export type AgentMessageStateData = {
readonly inboxId: string,
readonly isWorking: boolean,
readonly label: string,
};
export type AgentMessagesData = {
readonly reader: RecordReaderData,
readonly messages: TalkMessageData[],
};
export type AgentMessagesPage = {
agentMessages: AgentMessagesData,
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AgentPlaceData = {
readonly line: string,
readonly action: PageActionData | null,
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
readonly wait: AgentWaitData | null,
};
export type AgentStartFailureData = {
readonly reason: string,
readonly output: string | null,
readonly actions: PageActionData[],
readonly holding: AgentStartHoldData[],
};
export type AgentStartHoldData = {
readonly line: string,
readonly stop: PageActionData,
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
readonly readyTitle: string | null,
readonly place: AgentPlaceData | null,
};
export type AgentTalkSources = {
readonly agent: undefined,
readonly parentInboxes: undefined[],
readonly chats: undefined[],
};
export type BrowserChatsData = {
readonly actorId: string,
readonly since: string,
readonly openIds: string[],
readonly closedIds: string[],
};
export type BulkMessageEntryData = {
type: 'bulk-message',
readonly bulkId: string,
readonly html: string,
readonly textBlocks: TextBlockData[],
readonly requestsAnswer: boolean,
readonly receivers: BulkReceiverData[],
readonly quote: string,
contextMenu: MenuReferenceData | null,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type BulkReceiver = {
readonly actorId: string,
readonly message: undefined,
readonly delivery: MessageDelivery,
readonly href: string,
};
export type BulkReceiverData = {
readonly messageId: string,
readonly author: ChatAuthorData,
readonly delivery: MessageDeliveryData,
readonly href: string,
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
readonly input: string | null,
readonly output: string | null,
readonly refusal: string | null,
};
export type ChatActivityPage = {
items: ChatActivityData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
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
readonly agentActorId: string | null,
readonly workingLabel: string,
readonly thinkingLabel: string,
readonly waitingLabel: string,
readonly waitingFor: string | null,
readonly stoppingLabel: string,
readonly isOffline: boolean,
readonly isStarting: boolean,
readonly startLine: string | null,
readonly location: ProjectLocationData | null,
readonly branch: string | null,
readonly change: AgentChangeData | null,
readonly moment: ChatRunMomentData | null,
readonly startWait: AgentWaitData | null,
};
export type ChatAgentChoicesData = {
readonly accounts: AgentAccountChoiceData[],
readonly account: string,
readonly model: string,
readonly effort: string,
readonly saveHref: string,
readonly wait: string | null,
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
readonly switches: AgentSwitchesData | null,
};
export type ChatAgentStatus = 'working' | 'idle' | 'offline';
export type ChatAgentTextData = {
readonly runId: string,
readonly actorId: string,
readonly position: number,
readonly beganAt: string,
readonly thought: string | null,
readonly isWhole: boolean,
readonly replies: ChatWrittenReplyData[],
};
export type ChatAgentTurnData = {
readonly isWorking: boolean,
readonly isThinking: boolean,
readonly stop: ChatStopData | null,
readonly moment: ChatRunMomentData | null,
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
readonly journalName: string | null,
};
export type ChatCard = {
panel: ChatPanelData,
};
export type ChatCardEntryData = {
type: 'card',
readonly card: RecordCardData,
readonly panelHref: string | null,
readonly quote: string,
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
export type ChatComposerTopData = {
readonly component: PageComponentData,
readonly content: JournalData,
readonly seen: string[],
};
export type ChatConnectionData = {
readonly name: string,
readonly state: ChatConnectionState,
readonly since: string | null,
readonly waitingIds: string[],
readonly held: ChatHeldMessageData | null,
readonly workOptions: ChatWorkOptionData[],
readonly workSettings: PageActionData[],
readonly ending: ChatEndingData | null,
};
export type ChatConnectionState = 'connected' | 'away' | 'ended';
export type ChatConversationData = {
readonly key: string,
readonly title: string,
readonly reactions: string[],
readonly messageControls: MenuItemData[],
readonly emptyText: string,
readonly composerPlaceholder: string,
readonly sendLabel: string,
readonly markDialog: DialogReferenceData,
readonly changeMessageHref: string,
readonly mayWrite: boolean,
readonly unarchive: PageActionData | null,
};
export type ChatDockData = {
readonly chatKey: string,
readonly items: DockItemData[],
readonly label: string,
readonly overflowCount: number,
readonly overflowLabel: string,
readonly closeFinished: PageActionData | null,
};
export type ChatEditedFileData = {
readonly path: string,
readonly displayPath: string,
readonly added: number,
readonly removed: number,
readonly editKey: string,
readonly editedAt: string,
readonly gitMove: ChatGitMoveData | null,
readonly contextMenu: MenuReferenceData | null,
};
export type ChatEndingData = {
readonly text: string,
readonly at: string | null,
readonly actionLabel: string,
readonly dialog: DialogReferenceData,
};
export type ChatEntryChangesData = {
readonly chatKey: string,
readonly items: (ChatMessageEntryData| ChatMarkEntryData| AgentChangeEntryData| ChatCardEntryData| ChatMomentEntryData| TalkEntryData| BulkMessageEntryData)[],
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
readonly items: (ChatMessageEntryData| ChatMarkEntryData| AgentChangeEntryData| ChatCardEntryData| ChatMomentEntryData| TalkEntryData| BulkMessageEntryData)[],
readonly previousPosition: string | null,
readonly isAtEnd: boolean,
readonly changeCursor: string,
readonly openedAtKey: string | null,
};
export type ChatEntryPage = {
readonly records: (undefined | undefined)[],
readonly previous: undefined | null,
readonly hasNewer: boolean,
};
export type ChatEntryType = 'message' | 'mark' | 'agent-change' | 'card' | 'moment' | 'talk' | 'bulk-message';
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
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatFolderData = {
readonly id: string,
readonly project: string,
readonly name: string,
readonly path: string | null,
readonly argument: string | null,
readonly machine: string | null,
readonly machineKey: string,
readonly isOnline: boolean,
readonly skipsPermissionsWith: string[],
};
export type ChatGitMoveData = {
readonly type: GitMoveType,
readonly call: string,
};
export type ChatHeldMessageData = {
readonly messageId: string,
readonly answer: PageActionData,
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
readonly notice: ChatNoticeData | null,
readonly recordAddresses: RecordAddressData[],
};
export type ChatListItemData = {
readonly count: number,
readonly agent: ChatAgentMarkData | null,
readonly isFavorite: boolean,
readonly favoriteHref: string,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon | `${string}:${string}`,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type ChatMachineData = {
readonly name: string,
readonly drivers: string[],
readonly reason: string | null,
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
readonly isRunning: boolean,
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
readonly boxedInboxId: string | null,
readonly workMessageId: string | null,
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
};
export type ChatMarkType = 'working' | 'using' | 'activity' | 'refused' | 'record' | 'agent-messages' | 'work-message' | 'agent-change' | 'bulk-message';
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
readonly isImportant: boolean,
readonly isNarration: boolean,
readonly isMissed: boolean,
readonly writtenFor: ChatAuthorData | null,
readonly places: WrittenPlaceData[],
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type ChatMessageHitData = {
readonly id: string,
readonly writer: string,
};
export type ChatMessageRecordData = {
readonly label: string,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly href: string,
};
export type ChatMessageSearchData = {
readonly words: string | null,
readonly hits: ChatMessageHitData[],
readonly isCut: boolean,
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
accountOptions: AgentAccountChoiceData[],
machineAccountOptions: AgentAccountChoiceData[],
choiceOptions: NewAgentChoiceData[],
projectOptions: NewChatProjectsData,
startSection: NewChatStartSectionData | null,
machineOptions: ChatMachineData[],
folderOptions: ChatFolderData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatNotice = {
readonly text: string,
readonly command: string | null,
readonly action: PageActionData | null,
readonly detail: string | null,
readonly refusal: PageActionData | null,
readonly isBusy: boolean,
readonly blocker: string | null,
readonly choice: ChatNoticeChoiceData | null,
readonly since: string | null,
};
export type ChatNoticeChoiceData = {
readonly title: string,
readonly place: string,
};
export type ChatNoticeData = {
readonly text: string,
readonly detail: string | null,
readonly command: string | null,
readonly action: PageActionData | null,
readonly refusal: PageActionData | null,
readonly isBusy: boolean,
readonly blocker: string | null,
readonly choice: ChatNoticeChoiceData | null,
readonly since: string | null,
};
export type ChatPageLayout = {
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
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
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatPinData = {
readonly key: string,
readonly text: string,
readonly source: string,
readonly icon: Icon | `${string}:${string}`,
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
readonly openings: ChatPinOpeningResource[],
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
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatProcessesPage = {
processes: ProcessListData,
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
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
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatRecordsPanelPageLayout = {
items: PanelListData,
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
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
export type ChatRunMomentData = {
readonly runId: string,
readonly call: number,
readonly isOver: boolean,
};
export type ChatSearchData = {
readonly words: string,
readonly place: string,
readonly count: number,
readonly hits: ChatSearchHitData[],
readonly isOfMessages: boolean,
readonly placeRecord: string | null,
};
export type ChatSearchHitData = {
readonly title: string,
readonly href: string | null,
readonly record: string | null,
readonly line: string | null,
readonly messageCount: number,
readonly messages: ChatSearchMessageData[],
};
export type ChatSearchMessageData = {
readonly writer: string,
readonly at: string,
readonly line: string | null,
readonly href: string,
};
export type ChatSection = 'favorites' | 'others';
export type ChatSettingsCard = {
settings: ChatSettingsData,
panel: ChatPanelData,
};
export type ChatSettingsData = {
readonly letsReadOutside: boolean,
readonly notifiesWhenBehind: boolean,
readonly isEditable: boolean,
readonly href: string,
};
export type ChatSettingsResource = {
readonly id: string,
readonly inboxId: string,
readonly letsReadOutside: boolean,
};
export type ChatShowPage = {
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatStartAction = 'user' | 'agent';
export type ChatStartData = {
readonly notice: PageNoticeData,
readonly placeholder: string,
readonly sendLabel: string,
readonly url: string,
readonly hasAccount: boolean,
readonly addAccountLabel: string,
readonly addAccountHref: string,
};
export type ChatStartReceiptResource = {
readonly id: string,
readonly actorId: string,
readonly agentActorId: string,
readonly inboxId: string,
readonly action: ChatStartAction,
readonly keyDigest: string,
readonly inputDigest: string,
readonly placement: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ChatStartRequest = {
readonly action: ChatStartAction,
readonly keyDigest: string,
readonly inputDigest: string,
};
export type ChatStopData = {
readonly url: string,
readonly label: string,
readonly isRequested: boolean,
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
readonly lastWrittenAt: string | null,
readonly isNaming?: boolean,
};
export type ChatTabSide = 'others' | 'left' | 'right' | 'all';
export type ChatTabStandingData = {
readonly isWaiting: boolean,
readonly displayStatus: ChatTabStatus | null,
readonly agent: ChatAgentMarkData | null,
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
terminalOutputs?: TerminalOutputData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ChatTerminalPrompt = '$' | '#' | '>';
export type ChatUsersData = {
title: string,
closeLabel: string,
readonly line: string,
readonly users: ReaderSettingData[],
readonly accesses: AgentAccessLineData[],
readonly section: ShareSectionData | null,
};
export type ChatWorkOptionData = {
readonly action: PageActionData,
readonly isChosen: boolean,
readonly line: string | null,
};
export type ChatWrittenReplyData = {
readonly position: string,
readonly from: number,
readonly blocks: TextBlockData[],
};
export type ChatsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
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
landingCards: WayData[],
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
readonly isActionForWriters: boolean,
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
readonly isRepositoryOpened: boolean,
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
export type DeleteMessageMenuActionData = {
readonly page: PageActionData,
type: string,
};
export type DockItemActionPair = {
readonly pin: PageActionData | null,
readonly close: PageActionData | null,
};
export type DockItemData = {
readonly key: string,
readonly card: RecordCardData,
readonly isPinned: boolean,
readonly isFinished: boolean,
readonly pin: PageActionData | null,
readonly close: PageActionData | null,
readonly fromLabel: string,
readonly shownAt: string,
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
landingCards: WayData[],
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
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type FilesIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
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
landingCards: WayData[],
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
floatingDockItems?: Record<string, DockItemData | null>,
};
export type JournalToolAction = 'create' | 'update' | 'delete' | 'add' | 'remove' | 'read' | 'index' | 'answer' | 'start' | 'stop' | 'archive' | 'call' | 'copy' | 'import' | 'rename' | 'reset' | 'restore' | 'retry' | 'save';
export type MarkDetailType = 'given' | 'result' | 'refusal' | 'failure';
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
readonly actor: undefined,
readonly runSubject: string | null,
};
export type MarkedMessage = {
readonly message: undefined,
readonly memberIds: string[],
};
export type MessageDelivery = 'waiting' | 'delivered' | 'read' | 'replied';
export type MessageDeliveryData = {
readonly state: MessageDelivery,
readonly label: string,
readonly isRead: boolean,
};
export type MessageExtensionData = {
readonly component: PageComponentData,
};
export type MissedReplyData = {
readonly id: string,
readonly position: string,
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
readonly line: string | null,
readonly mark: DriverMarkData | null,
readonly note: string | null,
};
export type NewChatEntryData = {
readonly label: string,
readonly icon: Icon,
readonly dialog: DialogReferenceData,
};
export type NewChatFormData = {
readonly name: string | null,
readonly start: NewChatStartData,
readonly entries: NewChatEntryData[],
readonly accountDialog: DialogReferenceData,
readonly sendHref: string,
readonly elsewhere: ElsewhereCardData,
readonly asksWhere: boolean,
readonly terminals: TerminalProgramData[],
readonly offersLink: boolean,
readonly connectMachineHref: string | null,
};
export type NewChatMenuActionData = {
readonly href: string,
type: string,
};
export type NewChatProjectsData = {
readonly projects: ProjectChoiceData[],
readonly repositories: StartRepositoryData[],
};
export type NewChatStartData = {
readonly account: string | null,
readonly model: string | null,
readonly effort: string | null,
readonly project: string | null,
};
export type NewChatStartSectionData = {
readonly component: PageComponentData,
readonly isConnecting: boolean,
};
export type OpenChatData = {
readonly key: string,
readonly label: string,
readonly count: number,
readonly newWords: string | null,
readonly agent: ChatAgentMarkData | null,
readonly contextMenu: MenuReferenceData | null,
readonly isNaming?: boolean,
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
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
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
readonly processId: string,
readonly type: string,
readonly icon: Icon,
readonly command: string,
readonly output: string | null,
readonly emptyText: string,
readonly elapsedMs: number,
readonly exitCode: number | null,
readonly isRunning: boolean,
readonly isWaiting: boolean,
};
export type ProcessOutcome = 'queued' | 'starting' | 'running' | 'waiting' | 'stopping' | 'stopped' | 'finished' | 'success' | 'failed';
export type ProjectChoiceData = {
readonly option: CreationOptionData,
readonly startCommand: string | null,
readonly folders: CreationOptionData[],
readonly createHref: string | null,
readonly nameLimit: number | null,
readonly menu: MenuReferenceData | null,
readonly terminalCommand: string | null,
readonly retry: PageActionData | null,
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
export type RecordAddressData = {
readonly ownStart: string,
readonly besideStart: string,
};
export type RecordCardData = {
readonly label: string,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
readonly isActionForWriters: boolean,
readonly author?: PageLinkData,
};
export type RecordCardStatus = 'open' | 'waiting' | 'ended';
export type RecordCardValueData = {
readonly text: string | null,
readonly elapsedMs: number | null,
readonly phrase: string | null,
readonly tone: StateTone,
readonly memory: ProcessMemoryData | null,
readonly progress: ProcessProgressData | null,
readonly processId: string | null,
readonly runningSince: string | null,
readonly isWaitingForViewer: boolean,
};
export type RecordLine = {
readonly record: undefined,
readonly title: string,
readonly tool: string,
readonly key: string,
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
export type ReportedRecord = {
readonly name: string,
readonly action: PageActionData | null,
};
export type SealedContent = {
readonly binding: undefined,
readonly snapshot: string | null,
};
export type SealedMarkData = {
readonly binding: string[],
readonly payload: Record<string, any>,
};
export type SearchChatMenuActionData = {
type: string,
};
export type SearchCount = {
readonly total: number,
readonly isOfMessages: boolean,
};
export type SessionMarkData = {
readonly hook: string | null,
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
readonly icon: Icon | `${string}:${string}`,
readonly href: string,
};
export type ShownStep = {
readonly viewerIds: string[],
readonly entry: ChatEntryData,
};
export type StartChatData = {
readonly title: string,
readonly message: string,
readonly model?: string,
readonly effort?: string,
readonly project?: string,
readonly profile?: string,
readonly machine?: string,
readonly requestKey?: string,
};
export type StartRepositoryData = {
readonly project: string,
readonly name: string,
readonly isOpened: boolean,
};
export type StartedAgentActivityData = {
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
export type StartedAgentActivityPage = {
childActivity: StartedAgentActivityData[],
child: StartedAgentData,
childNow: StartedAgentNowData | null,
childTabs: ChildScreenTabData[],
childTab: string,
childCalls?: StartedAgentCallData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StartedAgentCallData = {
readonly key: string,
readonly input: string,
readonly output: string | null,
readonly command: ChatTerminalLineData | null,
readonly refusal: string | null,
};
export type StartedAgentChatPage = {
childMessages: TalkMessageData[],
child: StartedAgentData,
childNow: StartedAgentNowData | null,
childTabs: ChildScreenTabData[],
childTab: string,
childCalls?: StartedAgentCallData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StartedAgentData = {
readonly key: string,
readonly name: string,
readonly parentName: string | null,
readonly reader: RecordReaderData,
readonly stop: PageActionData | null,
};
export type StartedAgentFilesPage = {
childFiles: ChatEditedFileData[],
fileEditDetails?: ChatFileEditDetailsData[],
child: StartedAgentData,
childNow: StartedAgentNowData | null,
childTabs: ChildScreenTabData[],
childTab: string,
childCalls?: StartedAgentCallData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StartedAgentLogLine = {
readonly key: string,
readonly record: undefined,
readonly recordLabel: string,
readonly text: string,
readonly isImportant: boolean,
readonly writtenAt: string,
};
export type StartedAgentLogLineData = {
readonly key: string,
readonly recordLabel: string,
readonly href: string | null,
readonly text: string,
readonly isImportant: boolean,
readonly writtenAt: string,
};
export type StartedAgentNowData = {
readonly status: WorkStatus,
readonly label: string,
readonly line: string | null,
readonly text: string | null,
readonly runningSince: string | null,
};
export type StartedAgentOverviewData = {
readonly reportHtml: string | null,
readonly work: string | null,
readonly records: PanelItemData[],
readonly log: StartedAgentLogLineData[],
readonly activity: StartedAgentActivityData[],
};
export type StartedAgentOverviewPage = {
childOverview: StartedAgentOverviewData,
child: StartedAgentData,
childNow: StartedAgentNowData | null,
childTabs: ChildScreenTabData[],
childTab: string,
childCalls?: StartedAgentCallData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StartedAgentOwner = {
readonly agentId: string,
readonly userId: string,
};
export type StartedAgentPage = {
childOverview: StartedAgentOverviewData,
child: StartedAgentData,
childNow: StartedAgentNowData | null,
childTabs: ChildScreenTabData[],
childTab: string,
childCalls?: StartedAgentCallData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StartedAgentPageLayout = {
child: StartedAgentData,
childNow: StartedAgentNowData | null,
childTabs: ChildScreenTabData[],
childTab: string,
childCalls?: StartedAgentCallData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StartedAgentPanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly number: number | null,
readonly mark: PanelItemMarkData | null,
readonly aside: string | null,
readonly noteLine: string | null,
readonly version: string | null,
readonly hasEnded: boolean,
readonly noteTime: string | null,
readonly focus: PanelItemFocusData | null,
readonly lineHref: string | null,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon | `${string}:${string}`,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type StartedAgentReaderData = {
readonly title: string,
readonly icon?: Icon | `${string}:${string}`,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly pills: ReaderPillData[],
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
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly image: string | null,
};
export type StartedAgentStateData = {
readonly agentId: string,
readonly status: WorkStatus,
readonly label: string,
readonly facts: string,
readonly title: string | null,
readonly workingSince: string | null,
readonly menu: MenuReferenceData,
readonly isDismissed: boolean,
readonly labelHref: string | null,
};
export type StartedAgentTabPageLayout = {
child: StartedAgentData,
childNow: StartedAgentNowData | null,
childTabs: ChildScreenTabData[],
childTab: string,
childCalls?: StartedAgentCallData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StartedAgentTalk = {
readonly content: WorkMessageContent,
readonly child: undefined,
readonly state: StartedAgentStateData | null,
};
export type StartedAgentTerminalPage = {
childCommands: ChatTerminalLineData[],
terminalOutputs?: TerminalOutputData[],
child: StartedAgentData,
childNow: StartedAgentNowData | null,
childTabs: ChildScreenTabData[],
childTab: string,
childCalls?: StartedAgentCallData[],
openedPanelMessageId: string | null,
wordsOffers: WordsOfferData[],
messageExtensions: MessageExtensionData[],
chatSwitcher?: ChatSwitcherData,
messageSearch?: ChatMessageSearchData,
pins: ChatPinData[],
layout: ChatLayoutData,
cards: ChildCardData[],
cardBadges: Record<string, ChildCardBadgeData>,
headerActions: PageActionData[],
cardContents?: Record<string, Record<string, unknown> | undefined>,
panel: PagePanelData,
openPanel: ChatPanelData | null,
agentBar: ChatAgentBarData,
agentTurn: ChatAgentTurnData,
agentStarts: AgentStartsData | null,
entries: ChatEntryListData,
newestEntries: ChatEntryChangesData | null,
missedReplies: MissedReplyData[],
childStates?: StartedAgentStateData[],
agentActivity: ChatAgentActivityData[],
agentText: ChatAgentTextData | null,
dock: ChatDockData,
dockOverflow?: DockItemData[],
agentMenu: ChatAgentMenuData | null,
agentUsage: ChatAgentUsageData | null,
connection: ChatConnectionData | null,
composerTop: ChatComposerTopData[],
conversation: ChatConversationData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StartedAgentsCard = {
items: PanelListData,
startSwitch: ReaderSettingData | null,
panel: ChatPanelData,
};
export type StartedChatData = {
readonly agentActorId: string,
readonly inbox: undefined,
readonly placement: string | null,
readonly runId: string | null,
};
export type TalkData = {
readonly agentId: string | null,
readonly name: string,
readonly agent: ChatAuthorData,
readonly readers: ChatAuthorData[],
readonly between: string,
readonly badge: BadgeData | null,
readonly type: WorkMessageType,
readonly isByAssignee: boolean,
readonly title: string | null,
readonly mark: DriverMarkData | null,
readonly changes: string | null,
readonly state: StartedAgentStateData | null,
};
export type TalkEntryData = {
type: 'talk',
readonly html: string,
readonly textBlocks: TextBlockData[],
readonly message: TalkData,
readonly requestsAnswer: boolean,
readonly answered: ChatReplyData | null,
readonly href: string,
readonly quote: string,
contextMenu: MenuReferenceData | null,
readonly id: string,
readonly position: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly text: string,
readonly at: string,
readonly isByViewer: boolean,
};
export type TalkMessageData = {
readonly id: string,
readonly actorId: string,
readonly author: ChatAuthorData,
readonly isByAssignee: boolean,
readonly isOwn: boolean,
readonly at: string,
readonly text: string,
readonly html: string,
readonly textBlocks: TextBlockData[],
readonly attachments: ChatAttachmentData[],
readonly changes: string | null,
readonly requestsAnswer: boolean,
readonly isNarration: boolean,
};
export type TerminalOutputData = {
readonly key: string,
readonly output: string | null,
};
export type UndockItemData = {
readonly version?: number,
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
export type WordsOfferData = {
readonly component: PageComponentData,
};
export type WrittenPlaceData = {
readonly line: string,
readonly label: string,
readonly href: string,
};
export type WrittenReplyData = {
readonly beganAt: string,
readonly words: string,
};
export type WrittenTextData = {
readonly runId: string,
readonly actorId: string,
readonly position: number,
readonly beganAt: string,
readonly thinking: string | null,
readonly replies: WrittenReplyData[],
};
export const createChatLimits = {
    "label": 120,
    "model": 64,
    "effort": 16
}
export const createChatMarkLimits = {
    "subject": 200
}
export const createChatPinLimits = {
    "text": 120,
    "destination": 2000
}
export const firstMessageLimits = {
    "body": 20000
}
export const replyToChatMarkLimits = {
    "body": 20000
}
export const startChatLimits = {
    "title": 120,
    "message": 20000,
    "model": 64,
    "effort": 16,
    "profile": 26,
    "machine": 60,
    "requestKey": 120
}
export const updateChatMarkLimits = {
    "label": 60,
    "value": 400
}
