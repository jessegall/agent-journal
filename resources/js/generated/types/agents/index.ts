import { DriverMarkData, AccountLimitsData, MenuReferenceData, ReaderSettingData, PageActionData, BreadcrumbData, StateTone, AccountLoginResource, SetupHeaderData, SetupStepLayoutData, CreationFormData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, Icon, IconStatus, ListFactsData, RecordReaderData, PagePanelData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, MenuData, ReaderFieldData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, BadgeData, NativeSubagentData, MessageSender, JournalDto, HoldingProcessData, StartStep, ToolType } from '../core';
export type AccountAgentData = {
readonly name: string,
readonly href: string,
};
export type AccountAgentsData = {
readonly line: string,
readonly working: AccountAgentData[],
};
export type AccountBusyData = {
readonly label: string,
readonly until: string,
};
export type AccountCardData = {
readonly id: string,
readonly name: string,
readonly mark: DriverMarkData,
readonly line: string,
readonly accountLimits: AccountLimitsData | null,
readonly agents: AccountAgentsData,
readonly audience: string,
readonly signIn: AccountSignInData | null,
readonly busy: AccountBusyData | null,
readonly contextMenu: MenuReferenceData | null,
readonly sharing: AccountSharingData | null,
readonly renameUrl: string | null,
};
export type AccountProviderChoiceData = {
readonly value: string,
readonly mark: DriverMarkData,
readonly company: string,
readonly opensSignInPage: boolean,
};
export type AccountSharingData = {
readonly everyone: ReaderSettingData,
readonly isForEveryone: boolean,
readonly users: ReaderSettingData[],
};
export type AccountShowPage = {
shownAccountId: string,
accounts: AccountCardData[],
title: string,
addAction: PageActionData,
emptyLine: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AccountSignInData = {
readonly label: string,
readonly tone: StateTone,
readonly action: PageActionData | null,
};
export type AccountSignInPage = {
accountLogins: AccountLoginResource[],
openingText: string,
preparingText: string,
dockerAwayText: string,
failedTitle: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AccountlessAgentData = {
readonly actions: PageActionData[],
};
export type AccountsIndexPage = {
accounts: AccountCardData[],
title: string,
addAction: PageActionData,
emptyLine: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AccountsPageLayout = {
accounts: AccountCardData[],
title: string,
addAction: PageActionData,
emptyLine: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AccountsSetupPage = {
accountLogins: AccountLoginResource[],
connectedAccounts: ConnectedAccountData[],
addAccount: AddAccountDialogData,
nextHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AddAccountDialog = {
form: AddAccountDialogData,
logins: AccountLoginResource[],
connectedAccounts: ConnectedAccountData[],
};
export type AddAccountDialogData = {
readonly title: string,
readonly providers: AccountProviderChoiceData[],
readonly providerLabel: string,
readonly continueLabel: string,
readonly backLabel: string,
readonly connectedTitle: string,
readonly nameLabel: string,
readonly doneLabel: string,
readonly loginUrl: string,
readonly startingText: string,
readonly preparingText: string,
readonly dockerAwayText: string,
readonly openingText: string,
readonly signInStepTitle: string,
readonly signInStepLine: string,
readonly openLinkLabel: string,
readonly codeStepTitle: string,
readonly deviceCodeText: string,
readonly devicePageText: string,
readonly codeLabel: string,
readonly codeHint: string,
readonly sendCodeLabel: string,
readonly waitingText: string,
readonly connectingText: string,
readonly failedTitle: string,
readonly tryAgainLabel: string,
readonly isRenewal: boolean,
readonly accountId: string | null,
readonly lastFailure: string | null,
};
export type AgentActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type AgentAssignmentResource = {
readonly id: string,
readonly parentId: string,
readonly parentActorId: string,
readonly childId: string,
readonly childActorId: string,
readonly inboxId: string,
readonly messageId: string,
readonly receivedMessageId: string | null,
readonly originId: string | null,
readonly resultId: string | null,
readonly stoppedRunId: string | null,
readonly subject: string,
readonly requestDigest: string,
readonly inputDigest: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly receivedMessageNumber: number | null,
readonly receivedMessageVersion: number | null,
readonly provider: string | null,
readonly model: string | null,
readonly effort: string | null,
readonly workspaceMode: string | null,
readonly placement: string | null,
readonly originType: string | null,
readonly originHolderRevision: number | null,
readonly resultType: string | null,
readonly child: AgentResource | null,
readonly parent: AgentResource | null,
};
export type AgentCopiesPage = {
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
export type AgentCopyListItemData = {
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
export type AgentListFilter = 'all' | 'journal' | 'terminal';
export type AgentListItemData = {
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
export type AgentPanelPageLayout = {
reader: RecordReaderData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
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
export type AgentReaderData = {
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
export type AgentResource = {
readonly id: string,
readonly actorId: string,
readonly accountId: string,
readonly parentId: string | null,
readonly ownerActorId: string | null,
readonly stoppedWithActorId: string | null,
readonly number: number,
readonly name: string,
readonly driver: string,
readonly model: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly effort: string,
readonly startType: AgentStartType | null,
readonly originSubject: string | null,
readonly nativeKey: string | null,
readonly branch: string | null,
readonly role: string | null,
readonly isDismissed: boolean,
readonly compactWindow: number,
readonly isChoiceByHand: boolean,
readonly takesNewTasks: boolean,
readonly startsAgents: boolean,
readonly answersChildQuestions: boolean,
readonly hearsJournalErrors: boolean,
readonly stoppedProcesses: Record<string, string>,
readonly assignment: AgentAssignmentResource | null,
readonly children: AgentResource[] | null,
readonly nativeOccurrence: NativeOccurrenceResource | null,
readonly parent: AgentResource | null,
readonly isNative: boolean,
readonly worksInAgentContainer: boolean,
};
export type AgentRestartResource = {
readonly id: string,
};
export type AgentShowPage = {
reader: RecordReaderData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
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
export type AgentShowPageLayout = {
reader: RecordReaderData,
panel: PagePanelData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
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
export type AgentStartRequest = {
readonly actor: undefined,
readonly place: undefined,
readonly data: NewAgentData | ResumeAgentData | NativeSubagentData,
readonly existing: undefined | null,
readonly host: undefined | null,
};
export type AgentStartResource = {
readonly id: string,
readonly actorId: string,
readonly inboxId: string,
readonly cause: StartCause,
readonly status: AgentStartStatus,
readonly steps: StartProgressData[],
readonly failure: StartFailureData | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly beganAt: string | null,
};
export type AgentStartStatus = 'running' | 'finished' | 'failed' | 'abandoned';
export type AgentStartType = 'journal' | 'native';
export type AgentStatus = {
readonly actorId: string,
readonly owesReply: boolean,
readonly isOnline: boolean,
readonly isAway: boolean,
readonly awaited: string | null,
readonly isStarting: boolean,
readonly startLine: string | null,
readonly hasFailedStart: boolean,
readonly startWait: AgentWaitData | null,
};
export type AgentSwitchesData = {
readonly starting: ReaderSettingData,
readonly whileStarting: ReaderSettingData[],
readonly isStarting: boolean,
readonly apart: ReaderSettingData[],
};
export type AgentWaitData = {
readonly reason: AgentWaitReason,
readonly next: WaitNext,
readonly line: string,
};
export type AgentWaitReason = 'to_begin' | 'place' | 'folder' | 'machine' | 'provider_busy' | 'provider_unreachable' | 'provider_silent' | 'all_busy';
export type AgentWorkOutcome = {
readonly records: Record<string, number>,
readonly kept: Record<string, string>,
};
export type AgentsIndexPage = {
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
export type AgentsPageLayout = {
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
export type AssignmentReceiptData = {
readonly subject: string,
readonly requestDigest: string,
readonly inputDigest: string,
readonly provider?: string,
readonly model?: string,
readonly effort?: string,
readonly workspaceMode?: string,
readonly placement?: string,
readonly originType?: string,
readonly originId?: string,
readonly originHolderRevision?: number,
};
export type AwaitedAnswer = {
readonly askedAt: string,
readonly line: string,
};
export type AwaitedAnswers = {
readonly answers: AwaitedAnswer[],
readonly count: number,
};
export type BesideRun = {
readonly origin: undefined,
readonly isInCopy: boolean,
readonly commit: string | null,
};
export type BulkMessageOutcome = {
readonly sent: SentMessage[],
readonly leftOut: LeftOutAgent[],
};
export type CleanUpAgentData = {
readonly lostFiles: string[],
};
export type ConnectedAccountData = {
readonly label: string,
readonly renameUrl: string,
};
export type ContextSize = {
readonly tokens: number,
readonly asked: number,
};
export type CoveredBrief = {
readonly messageId: string,
readonly record: undefined,
readonly isPaused: boolean,
readonly label: string | null,
};
export type CreateAgentData = {
readonly name?: string,
readonly driver: string,
readonly model: string,
readonly effort: string,
readonly role?: string,
};
export type DeleteAgentData = {
readonly isForced: boolean,
readonly deletedChatId: string | null,
};
export type DeleteAgentWorkData = {
readonly agents: string[],
};
export type DeliveryObservation = {
readonly causeKey: string,
readonly messageIds: string[],
readonly status: TurnDeliveryStatus,
readonly reason: string | null,
};
export type DeliveryVersionData = {
readonly version: number,
};
export type DropOutReason = 'turn_cut_off';
export type DroppedOutData = {
readonly runId: string,
readonly records: string[],
readonly dueAt: string | null,
readonly givenUpAt: string | null,
};
export type FamilyLink = {
readonly type: AgentStartType,
readonly originSubject: string,
readonly nativeKey: string | null,
};
export type FileText = {
readonly named: string,
readonly whole: string,
};
export type GoOnAfterStopData = {
readonly runningProcessIds: string[],
};
export type GoalCandidate = {
readonly id: string,
readonly actorId: string,
readonly accountId: string,
readonly parentId: string | null,
readonly isNative: boolean,
};
export type GoalCurrent = {
readonly record: undefined,
readonly priority: number,
readonly name: string | null,
};
export type GoalItem = {
readonly actorId: string,
readonly record: undefined,
readonly goal: undefined,
readonly holderRevision: number,
readonly sentence: string,
readonly name: string,
readonly priority: number,
readonly isActive: boolean,
readonly isInTesting: boolean,
readonly label: string | null,
readonly brief: string | null,
readonly isInOverview: boolean,
readonly readBrief: string | null,
readonly readingTool: string | null,
readonly waitReason: string | null,
readonly restartWords: string | null,
readonly ownerActorId: string | null,
readonly rule: RestartRule,
readonly status: string | null,
readonly listingTool: string | null,
};
export type GoalOffer = {
readonly source: string,
readonly record: undefined,
readonly actorId: string,
readonly giverActorId: string,
readonly holderRevision: number,
readonly priority: number,
readonly isAssigned: boolean,
readonly isOrdered: boolean,
};
export type GoalPosition = {
readonly ahead: number,
readonly current: GoalWork | null,
};
export type GoalStanding = {
readonly isHeld: boolean,
readonly ahead: number,
readonly current: GoalCurrent | null,
};
export type GoalStop = {
readonly heldKeys: string[],
readonly isQuiet: boolean,
readonly lead: GoalItem | null,
readonly source: string | null,
};
export type GoalWork = {
readonly doing: string,
readonly record: undefined,
};
export type HeldNoticeData = {
readonly text: string,
readonly inboxId: string | null,
readonly version: number | null,
readonly needsOwnTurn: boolean,
readonly heldId: string | null,
readonly startsAgent: boolean,
readonly writerId: string | null,
};
export type HoldAgentNoticeData = {
readonly source: string,
readonly text: string,
readonly inboxId: string | null,
readonly version: number | null,
readonly writerId: string | null,
};
export type InLinkedFolder = {
readonly project: string,
readonly machine: string,
readonly folder: string,
};
export type InboxMessageNotice = {
readonly agentActorId: string,
readonly inboxId: string,
readonly messageId: string,
readonly messageText: string,
readonly version: number,
readonly writerId: string,
};
export type JournalReading = {
readonly line: string,
readonly state: string,
readonly values: Record<string, any>,
};
export type LeftOutAgent = {
readonly agent: string,
readonly reason: string,
};
export type MainAgentStatus = 'working' | 'idle' | 'offline';
export type MessageBatch = {
readonly text: string,
readonly versions: Record<string, number>,
readonly writerIds: Record<string, string>,
};
export type MessageWriter = {
readonly name: string,
readonly label: string,
readonly sender: MessageSender,
readonly warnings: string[],
};
export type MoveBusyTurnData = {
readonly inboxId: string,
readonly busy: UsedChoiceData,
readonly next: UsedChoiceData,
readonly firstMessageId: string | null,
};
export type NativeOccurrenceResource = {
readonly id: string,
readonly hostActorId: string,
readonly driverRunId: string,
readonly childId: string | null,
readonly sessionDigest: string,
readonly occurrence: string,
readonly sequence: number,
readonly status: NativeStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: AgentResource | null,
};
export type NativeStatus = 'running' | 'finished' | 'interrupted';
export type NewAgentData = {
readonly provider: string,
readonly model: string,
readonly effort: string,
readonly label: string,
readonly accountId: string | null,
readonly role: string | null,
};
export type NextLookData = {
readonly dueAt: string | null,
};
export type ObservedInRun = {
readonly hostId: string,
readonly run: undefined,
readonly change: OccurrenceChange,
};
export type OccurrenceChange = {
readonly occurrence: string,
readonly sequence: number,
readonly status: NativeStatus,
readonly sessionDigest: string,
};
export type OnMachine = {
readonly name: string,
readonly origin: undefined | null,
readonly project: string | null,
readonly commit: string | null,
readonly sourceInbox: string | null,
};
export type OnServer = object;
export type OpenWork = {
readonly actorId: string,
readonly record: undefined,
readonly words: string,
readonly isQuietFine: boolean,
readonly ownerActorId: string | null,
readonly rule: RestartRule,
readonly isGoal: boolean,
readonly coveredBy: string | null,
};
export type OverviewPart = 'overview' | 'journal';
export type PreparedAgentStart = {
readonly driver: string,
readonly accountId: string,
readonly details: JournalDto | null,
readonly placement: string | null,
};
export type RecordNotice = {
readonly agentActorId: string,
readonly record: undefined,
readonly line: string,
};
export type RenameAccountMenuActionData = {
type: string,
};
export type RequiredAction = 'answer' | 'report' | 'read' | 'read_and_answer';
export type RequiredDuty = {
readonly item: RequiredGoalItem,
readonly what: string,
};
export type RequiredGoalItem = {
readonly inboxId: string,
readonly messageId: string,
readonly action: RequiredAction,
readonly usedToolUses: number,
readonly isCounted: boolean,
readonly howToRead: string | null,
readonly on: string | null,
readonly isPaused: boolean,
readonly record: undefined | null,
};
export type RequiredStop = {
readonly items: RequiredGoalItem[],
readonly refusedStops: number,
readonly isQuiet: boolean,
readonly dutyRefusals: number,
};
export type RequiredSubject = {
readonly item: RequiredGoalItem,
readonly writerId: string,
readonly writer: string,
readonly chat: string,
};
export type RestartRule = {
readonly pauses: number[],
readonly mayTakeOtherAccount: boolean,
};
export type ResumeAgentData = {
readonly agentId: string,
readonly inboxId: string,
};
export type ScriptsManifest = {
readonly scripts: any,
readonly packageRunner: any | null,
};
export type SendMessagesData = {
readonly body: string,
readonly to: string[],
readonly includesChildren: boolean,
readonly requestsAnswer: boolean,
readonly requestKey?: string,
};
export type SentMessage = {
readonly name: string,
readonly inbox: string,
readonly number: number,
};
export type StartCause = 'first' | 'update' | 'again';
export type StartFailureData = {
readonly reason: string,
readonly output: string | null,
readonly isSignInNeeded: boolean,
readonly holding: HoldingProcessData[],
readonly isDroppedOut: boolean,
};
export type StartObservation = {
readonly status: AgentStartStatus,
readonly steps: StartStep[],
readonly cause: StartCause,
readonly failure: StartFailureData | null,
readonly holderName: string | null,
readonly providerWait: AgentWaitData | null,
};
export type StartProgressData = {
readonly step: StartStep,
readonly status: StartStepStatus,
readonly changedAt: string,
readonly holderName: string | null,
readonly providerWait: AgentWaitData | null,
};
export type StartStepStatus = 'waiting' | 'running' | 'done' | 'failed';
export type StartedAgent = {
readonly agent: undefined,
readonly mayRunTurn: boolean,
readonly opened: StartedConversationData | null,
readonly runId: string | null,
};
export type StartedConversationData = {
readonly agentActorId: string,
readonly inbox: undefined,
readonly placement: string | null,
readonly runId: string | null,
};
export type StoppedAgent = {
readonly agentId: string,
readonly name: string,
readonly role: string | null,
readonly inboxId: string,
readonly reason: string,
};
export type StoppedAlongData = {
readonly stopperActorId: string,
readonly processes: Record<string, string>,
};
export type StoppedBecause = 'no_report' | 'parent_stopped' | 'cut_off';
export type StoppedReason = 'copy' | 'copy_unread' | 'kept' | 'loose_files' | 'open_children' | 'open_work' | 'question' | 'stopped' | 'unmerged_commits' | 'unread';
export type StoppedReportData = {
readonly runId: string,
};
export type SwitchAgentAbilitiesData = {
readonly startsAgents?: boolean,
readonly answersChildQuestions?: boolean,
readonly hearsJournalErrors?: boolean,
};
export type SwitchAgentAccountData = {
readonly model: string,
readonly effort: string,
readonly isHandover: boolean,
readonly isAutomatic: boolean,
};
export type TextNotice = {
readonly agentActorId: string,
readonly inboxId: string,
readonly notice: string,
readonly writers: string[],
readonly about: string | null,
};
export type TomlTable = {
readonly name: string,
entries: Record<string, string>,
};
export type TurnDeliveryResource = {
readonly id: string,
readonly actorId: string,
readonly inboxId: string,
readonly causeKey: string,
readonly messageIds: string[],
readonly status: TurnDeliveryStatus,
readonly version: number,
readonly reason: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type TurnDeliveryStatus = 'waiting' | 'sending' | 'accepted';
export type TurnInInbox = {
readonly actorId: string,
readonly inboxId: string,
readonly prompt: string,
readonly messageIds: string[],
readonly isAgain: boolean,
};
export type UntakenNews = {
readonly count: number,
readonly since: string,
};
export type UpdateAgentData = {
readonly name?: string,
readonly model?: string,
readonly effort?: string,
readonly compactWindow?: number,
readonly isKept?: boolean,
readonly takesNewTasks?: boolean,
};
export type UsedChoiceData = {
readonly accountId: string,
readonly provider: string,
readonly model: string,
readonly effort: string,
};
export type WaitNext = 'starts_by_itself' | 'tries_again' | 'tries_each_half_minute' | 'keeps_waiting';
export type WorkMessageContent = {
readonly agentId: string,
readonly type: WorkMessageType,
readonly isByAssignee: boolean,
readonly title: string | null,
readonly text: string | null,
readonly changedFiles: number,
readonly writtenAt: string,
readonly requestsAnswer: boolean,
readonly answered: undefined | null,
};
export type WorkMessageResource = {
readonly id: string,
readonly agentId: string,
readonly messageId: string | null,
readonly type: WorkMessageType,
readonly isByAssignee: boolean,
readonly title: string | null,
readonly body: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly changedFiles: number,
readonly requestsAnswer: boolean | null,
readonly agent: AgentResource | null,
readonly repliesToMessageId: string | null,
};
export type WorkMessageType = 'job' | 'message' | 'report' | 'end';
export type WorkProgress = {
readonly status: WorkStatus,
readonly title: string | null,
readonly work: string | null,
readonly currentTool: ToolType | null,
readonly result: string | null,
readonly startedAt: string,
readonly changedAt: string,
readonly waitingFor: WorkWait | null,
readonly stoppedBecause: StoppedBecause | null,
};
export type WorkStanding = {
readonly agentId: string,
readonly status: WorkStatus,
readonly digest: string,
readonly progress: WorkProgress | null,
};
export type WorkStatus = 'starting' | 'running' | 'waiting' | 'interrupted' | 'stopped' | 'finished';
export type WorkWait = {
readonly words: string,
readonly isForUser: boolean,
readonly agentId: string | null,
};
export type WorkWords = {
readonly type: WorkMessageType,
readonly isByAssignee: boolean,
readonly body: string | null,
readonly title: string | null,
readonly messageId: string | null,
};
export const createAgentLimits = {
    "name": 120,
    "driver": 64,
    "model": 64,
    "effort": 16,
    "role": 120
}
export const deleteAgentWorkLimits = {
    "agents": 20
}
export const newAgentLimits = {
    "model": 64,
    "effort": 16,
    "label": 120
}
export const sendMessagesLimits = {
    "body": 20000,
    "requestKey": 120
}
export const switchAgentAccountLimits = {
    "model": 64,
    "effort": 16
}
export const updateAgentLimits = {
    "name": 120,
    "model": 64,
    "effort": 16
}
