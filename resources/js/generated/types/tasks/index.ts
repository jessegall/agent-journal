import { ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, PageActionData, ListDetailData, BreadcrumbData, ReaderSectionData, RecordReaderData, ReaderSettingData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, ChildCardData, ChildCardBadgeData, PagePanelData, PanelListData, CreationOptionData, DialogReferenceData, PageComponentData, SettingData, DriverMarkData, CreationFormData, Icon, ReaderStateData, MenuReferenceData, IconStatus, PageLinkData, ListFactsData, ListItemGroupData, PanelItemMarkData, PanelItemFocusData, MenuData, ReaderFieldData, ReaderPillData, TextBlockData, ReaderNoticeData, ReaderOutlineData, BadgeData } from '../core';
import { WordsOfferData, MessageExtensionData, ChatSwitcherData, ChatMessageSearchData, ChatPinData, ChatLayoutData, ChatPanelData, ChatAgentBarData, ChatAgentTurnData, AgentStartsData, ChatEntryListData, ChatEntryChangesData, MissedReplyData, StartedAgentStateData, ChatAgentActivityData, ChatAgentTextData, ChatDockData, DockItemData, ChatAgentMenuData, ChatAgentUsageData, ChatConnectionData, ChatComposerTopData, ChatConversationData, RecordCardStatus, RecordCardValueData } from '../chat';
export type ActorTasksPage = {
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
export type AssignTaskData = {
readonly holder: string,
};
export type AssignedTasksData = {
readonly tasks: string[],
};
export type BlockTaskData = {
readonly reason: string,
readonly waitsFor: string[],
readonly until?: string,
readonly check?: string,
readonly opensWhen: OpensWhen,
};
export type ChatFocus = {
readonly since: string | null,
readonly isWorking: boolean,
};
export type ChatTaskPage = {
messages: ReaderSectionData,
timeline: TimelineData,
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
export type ChatTasksPage = {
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
export type ChooseTaskProjectsData = {
readonly proposed: string[],
readonly project: string,
readonly others: string[],
};
export type CreateTaskData = {
readonly title: string,
readonly brief: string | null,
readonly priority: number,
readonly complexity: number | null,
readonly messages: string[],
readonly holder: string | null,
readonly project: string | null,
};
export type CreateTaskLogData = {
readonly text: string,
readonly isImportant: boolean,
};
export type DecidedPriority = {
readonly priority: number,
readonly line: string,
readonly decider: string,
readonly address: string,
};
export type ExampleTask = {
readonly key: string,
readonly number: number,
readonly status: TaskStatus,
readonly holder: string | null,
readonly addedAt: string,
readonly changedAt: string,
readonly needsUser: boolean,
readonly waitsForNumber: number | null,
readonly logs: ExampleTaskLog[],
};
export type ExampleTaskLog = {
readonly key: string,
readonly writtenAt: string,
readonly isImportant: boolean,
};
export type GivenTaskFacts = {
readonly words: undefined,
readonly actorId: string,
};
export type HolderChoices = {
readonly options: CreationOptionData[],
readonly hasMore: boolean,
};
export type IdleAgent = {
readonly actorId: string,
readonly reach: number,
readonly projectId: string | null,
};
export type LinkedTaskCompletedConditionData = {
readonly subject: string | null,
readonly key: string,
};
export type MakeTaskData = {
readonly title: string,
readonly brief: string,
readonly holder: string,
readonly project: string,
};
export type MessageTaskOfferData = {
readonly dialog: DialogReferenceData,
readonly component: PageComponentData,
};
export type ModelAssignment = {
readonly task: undefined,
readonly model: string,
readonly holder: string | null,
};
export type ModelLevelData = {
readonly from: SettingData,
readonly upTo: SettingData,
};
export type ModelLevelDriverData = {
readonly driver: string,
readonly mark: DriverMarkData,
readonly levels: ModelLevelData[],
};
export type ModelLevelsData = {
readonly drivers: ModelLevelDriverData[],
readonly words: string[],
};
export type MoveTaskData = {
readonly project: string,
};
export type NextTask = {
readonly task: undefined,
readonly source: string | null,
};
export type OpensWhen = 'all' | 'any';
export type PlannedWait = {
readonly type: string,
readonly subjectId: string,
readonly value: string | null,
readonly opensAt: string | null,
readonly needsUser: boolean,
readonly inboxId: string | null,
};
export type ProjectTasksPage = {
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
export type TaskActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type TaskCardData = {
readonly line: string,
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
export type TaskCheckNoteData = {
readonly needsUser: boolean,
readonly problem: string | null,
};
export type TaskCheckOutcome = {
readonly isPassing: boolean,
readonly problem: string | null,
};
export type TaskCompletedConditionData = {
readonly key: string,
};
export type TaskCompletedFacts = {
readonly actorId: string,
};
export type TaskComplexity = 1 | 2 | 3 | 4 | 5;
export type TaskCreatedPayload = {
readonly number: number,
readonly title: string,
readonly authorId: string,
readonly status: string,
};
export type TaskGivenConditionData = {
readonly words: string[],
readonly key: string,
};
export type TaskGroup = {
readonly name: string,
readonly taskIds: string[],
};
export type TaskHolding = 'held' | 'anyone' | 'lost';
export type TaskListFilter = 'all' | 'open' | 'done';
export type TaskListItemData = {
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
export type TaskLogResource = {
readonly id: string,
readonly taskId: string,
readonly actorId: string,
readonly number: number,
readonly text: string,
readonly isImportant: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: TaskResource | null,
};
export type TaskLogView = {
readonly lineCount: number,
readonly isImportantOnly: boolean,
};
export type TaskNews = 'given' | 'work_over' | 'moved' | 'opened' | 'next' | 'still_started';
export type TaskPanelItemData = {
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
export type TaskPlace = 'project' | 'outside' | 'unknown';
export type TaskProjectChoiceResource = {
readonly id: string,
readonly actorId: string,
readonly taskChanges: Record<string, number>,
readonly createdAt: string,
readonly updatedAt: string,
};
export type TaskReaderData = {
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
export type TaskResource = {
readonly id: string,
readonly actorId: string,
readonly holderActorId: string | null,
readonly projectId: string | null,
readonly giverActorId: string | null,
readonly briefActorId: string | null,
readonly number: number,
readonly title: string,
readonly brief: string | null,
readonly status: TaskStatus,
readonly outcome: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly priority: number,
readonly complexity: number | null,
readonly startedAt: string | null,
readonly projectChanges: number,
readonly holderRevision: number,
readonly holding: TaskHolding,
readonly place: TaskPlace,
readonly blockedReason: string | null,
readonly opensWhen: OpensWhen,
readonly endedAt: string | null,
readonly waitingSince: string | null,
readonly importantLogs: TaskLogResource[] | null,
readonly lastLog: TaskLogResource | null,
readonly logs: TaskLogResource[] | null,
readonly logsInOrder: TaskLogResource[] | null,
readonly waits: TaskWaitResource[] | null,
};
export type TaskShowPage = {
reader: RecordReaderData,
messages: ReaderSectionData,
timeline: TimelineData,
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
export type TaskStart = 'by-itself' | 'by-choice';
export type TaskStatus = 'open' | 'started' | 'blocked' | 'testing' | 'completed' | 'cancelled';
export type TaskStatusAction = 'start' | 'finish' | 'block' | 'open' | 'cancel';
export type TaskUserStep = {
readonly action: string,
readonly about: string,
readonly postAddress: string | null,
readonly command: string | null,
readonly footnote: string | null,
readonly deciderActorIds: string[] | null,
};
export type TaskWaitLine = {
readonly text: string,
readonly address: string | null,
readonly waitId: string | null,
readonly userStep: TaskUserStep | null,
};
export type TaskWaitRecord = {
readonly type: string,
readonly isMet: boolean,
readonly needsUser: boolean,
readonly recordId: string | null,
readonly until: string | null,
};
export type TaskWaitResource = {
readonly id: string,
readonly taskId: string,
readonly subjectId: string,
readonly actorId: string,
readonly inboxId: string | null,
readonly type: string,
readonly value: string | null,
readonly isMet: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly problem: string | null,
readonly needsUser: boolean,
readonly root: TaskResource | null,
};
export type TaskWaitTarget = {
readonly subjectId: string,
readonly line: string,
readonly overLine: string,
readonly isOver: boolean,
readonly address: string | null,
readonly userStep: TaskUserStep | null,
readonly inboxId: string | null,
};
export type TasksIndexPage = {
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
export type TasksPageLayout = {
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
export type TextTaskOfferData = {
readonly dialog: DialogReferenceData,
readonly record: string,
readonly component: PageComponentData,
};
export type TimelineData = {
readonly title: string,
readonly entries: TimelineEntryData[],
readonly count: number,
readonly hasImportant: boolean,
readonly isImportantOnly: boolean,
readonly nextLineCount: number | null,
readonly importantLabel: string,
readonly importantOnlyLabel: string,
readonly emptyText: string,
};
export type TimelineEntryData = {
readonly id: string,
readonly writtenAt: string,
readonly writer: string,
readonly text: string,
readonly isImportant: boolean,
};
export type UpdateTaskData = {
readonly title?: string,
readonly brief?: string,
readonly status?: TaskStatus,
readonly outcome?: string,
readonly priority?: number,
readonly complexity?: number,
};
export const assignTaskLimits = {
    "holder": 191
}
export const blockTaskLimits = {
    "reason": 2000,
    "waitsFor": 10,
    "check": 2000
}
export const chooseTaskProjectsLimits = {
    "project": 191
}
export const createTaskLimits = {
    "title": 200,
    "messages": 20,
    "holder": 191,
    "project": 191
}
export const linkedTaskCompletedConditionLimits = {
    "subject": 100,
    "key": 80
}
export const moveTaskLimits = {
    "project": 191
}
export const taskCompletedConditionLimits = {
    "key": 80
}
export const taskGivenConditionLimits = {
    "words": 64,
    "key": 80
}
export const updateTaskLimits = {
    "title": 200
}
