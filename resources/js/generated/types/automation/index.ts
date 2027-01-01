import { Icon, PageActionData, PageComponentData, MenuReferenceData, IconStatus, PageLinkData, DriverMarkData, BreadcrumbData, ReaderSectionData, ListFactsData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, CreationFieldData, CreationOptionData, TriggerInputData, ChainData, TriggerPluralData } from '../core';
import { RecordCardStatus, RecordCardValueData, ChatPanelData } from '../chat';
export type ActionAnswerData = {
readonly key: string,
readonly input?: Record<string, string>,
};
export type ActionData = {
readonly key: string,
readonly input: Record<string, string>,
readonly recipientId: string,
};
export type ActionDescriptionData = {
readonly label: string,
readonly doneLabel: string,
readonly needsText: boolean,
readonly namesRecipient: boolean,
readonly assigneeField: string | null,
readonly icon: Icon,
readonly sendsToChat: boolean,
readonly outsideLabel: string | null,
readonly joints: Record<string, string>,
};
export type AskForAutomationData = {
readonly place: string,
readonly body: string,
readonly timezone: string,
readonly files: undefined[],
};
export type AutomateMessageMenuActionData = {
readonly fields: {
trigger: {
type: TriggerType,
phrase: string,
actorId?: string,
},
},
readonly place: string,
readonly createHref: string,
type: string,
};
export type AutomatedMessageData = {
readonly text: string,
readonly to: string | null,
};
export type AutomationApprovalData = {
readonly icon: Icon,
readonly title: string,
readonly line: string,
};
export type AutomationDraftCardData = {
readonly actions: PageActionData[],
readonly approvals: AutomationApprovalData[],
readonly line: string | null,
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: string,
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
export type AutomationDraftData = {
readonly id: string,
readonly version: number,
readonly title: string,
readonly name: string,
readonly chat: string,
readonly chatMark: DriverMarkData | null,
readonly editorMark: DriverMarkData | null,
readonly ask: DraftAskData | null,
readonly isWriting: boolean,
readonly recipient: string,
readonly place: string,
readonly trigger: DraftTriggerData,
readonly actionKey: string,
readonly actionInput: Record<string, string>,
readonly limit: Limit,
readonly integrations: AutomationIntegrationData[],
readonly left: string[],
readonly leftLabel: string,
readonly restricted: boolean,
readonly canChange: boolean,
readonly changeHref: string,
readonly moveHref: string,
readonly turnOn: PageActionData,
readonly run: PageActionData,
readonly delete: PageActionData,
readonly lastRun: DraftRunData | null,
readonly approvals: AutomationApprovalData[],
};
export type AutomationDraftPage = {
draft: AutomationDraftData,
draftRuns: AutomationRunItemData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AutomationDraftResource = {
readonly id: string,
readonly actorId: string,
readonly place: string,
readonly fields: Record<string, any>,
readonly version: number,
readonly createdAt: string,
readonly updatedAt: string,
};
export type AutomationExample = {
readonly key: string,
readonly position: number,
readonly words: string,
readonly icon: Icon,
readonly tone: ExampleTone,
readonly tabs: ExampleTab[],
readonly trigger: ExampleTrigger,
readonly texts: string[],
readonly actionKey: string,
readonly services: string[],
readonly serviceIcon: Icon,
};
export type AutomationExampleData = {
readonly key: string,
readonly icon: Icon,
readonly tone: ExampleTone,
readonly tabs: ExampleTab[],
readonly name: string,
readonly line: string,
readonly whenIcon: Icon,
readonly when: string,
readonly actionIcon: Icon,
readonly action: string,
readonly service: string | null,
readonly serviceIcon: Icon,
};
export type AutomationHistoryData = {
readonly runs: AutomationRunItemData[],
readonly runNow: PageActionData | null,
};
export type AutomationIntegrationData = {
readonly key: string,
readonly reference: string,
readonly name: string,
readonly icon: Icon,
readonly state: ServiceState,
readonly stateLabel: string,
readonly hasChanges: boolean,
readonly changes: ChangePermission,
readonly canManage: boolean,
readonly href: string,
readonly action: PageActionData | null,
readonly image: string | null,
};
export type AutomationLandingData = {
readonly start: AutomationStartData,
readonly line?: string,
readonly sections: ReaderSectionData[],
readonly component?: PageComponentData,
};
export type AutomationLimitsData = {
readonly title: number,
readonly phrase: number,
readonly command: number,
readonly hours: number,
readonly minutes: number,
readonly minutesMinimum: number,
};
export type AutomationListFilter = 'all' | 'on' | 'off' | 'done' | 'needs_you';
export type AutomationListItemData = {
readonly when: string | null,
readonly what: string | null,
readonly at: string | null,
readonly isPaused: boolean,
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
export type AutomationNewPage = {
start: AutomationStartData,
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
export type AutomationOfferData = {
readonly place: string,
readonly createHref: string,
readonly openings: string[],
readonly phraseLimit: number,
readonly speakers: ChatAutomationSpeakerData[],
readonly component: PageComponentData,
};
export type AutomationResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly place: string,
readonly status: AutomationStatus,
readonly trigger: TriggerData,
readonly action: ActionData,
readonly nextAt: string | null,
readonly version: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly slotAt: string | null,
readonly limit: Limit,
readonly lastRunAt: string | null,
readonly editedVersion: number,
readonly historyVersion: number,
readonly integrations: Record<string, Record<string, any>>,
readonly approvedAt: string | null,
readonly isOffByUser: boolean,
readonly runs: AutomationRunResource[] | null,
readonly runsWaiting: AutomationRunResource[] | null,
readonly permitsWork: boolean,
readonly awaitsDecision: boolean,
readonly checkState: CheckStateData | null,
};
export type AutomationRunItemData = {
readonly id: string,
readonly at: string,
readonly until: string | null,
readonly startedAt: string | null,
readonly cause: string,
readonly outcome: string,
readonly hasFailed: boolean,
readonly hasSucceeded: boolean,
readonly reason: string | null,
readonly href: string | null,
readonly tryAgain: PageActionData | null,
readonly output: string | null,
};
export type AutomationRunMomentData = {
readonly automationId: string,
readonly run: ChatAutomationRunData,
readonly panelHref: string,
readonly component: PageComponentData,
readonly about: string,
readonly label: string,
};
export type AutomationRunResource = {
readonly id: string,
readonly automationId: string,
readonly occurrence: string,
readonly version: number,
readonly status: RunStatus,
readonly scheduledAt: string,
readonly receipt: string | null,
readonly reason: string | null,
readonly finishedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly times: number,
readonly scheduledUntil: string | null,
readonly cause: RunCause,
readonly actionKey: string | null,
readonly automation: AutomationResource | null,
};
export type AutomationShowPage = {
automationReader: Record<string, any>,
automationHome: Record<string, any>,
automationHistory: AutomationHistoryData,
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
export type AutomationStartData = {
readonly places: AutomationStartPlaceData[],
readonly tabs: ExampleTabData[],
readonly examples: AutomationExampleData[],
readonly createHref: string,
readonly askHref: string,
};
export type AutomationStartPlaceData = {
readonly place: string,
readonly inboxId: string,
readonly label: string,
readonly mark: DriverMarkData,
};
export type AutomationStatus = 'on' | 'off' | 'needs_you' | 'done' | 'trial';
export type AutomationsCard = {
automations: ChatAutomationsData,
drafts: ChatDraftsData,
panel: ChatPanelData,
};
export type AutomationsIndexPage = {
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
export type AutomationsPageLayout = {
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
export type BoundedCheck = {
readonly word: string,
};
export type CatchUp = 'only-last' | 'every-one';
export type ChangeAutomationDraftData = {
readonly fields: Record<string, any>,
};
export type ChangePermission = 'ask' | 'allow';
export type ChatAutomationActionData = {
readonly value: string,
readonly label: string,
readonly needsText: boolean,
readonly icon: Icon,
readonly sendsToChat: boolean,
readonly namesRecipient: boolean,
readonly joints: Record<string, string>,
readonly fields: CreationFieldData[],
readonly required: string[],
};
export type ChatAutomationChoicesData = {
readonly actions: ChatAutomationActionData[],
readonly speakers: ChatAutomationSpeakerData[],
readonly events: ChatAutomationEventData[],
readonly destinations: ChatAutomationPlaceData[],
readonly sources: ChatAutomationPlaceData[],
readonly checkTargets: CreationOptionData[],
readonly integrations: AutomationIntegrationData[],
readonly limits: AutomationLimitsData,
readonly connectHref: string,
};
export type ChatAutomationData = {
readonly id: string,
readonly number: number,
readonly title: string,
readonly status: string,
readonly isOn: boolean,
readonly needsSomeone: boolean,
readonly nextAt: string | null,
readonly trigger: ChatAutomationTriggerData,
readonly when: string,
readonly actionKey: string,
readonly actionLabel: string,
readonly text: string | null,
readonly version: number,
readonly limit: Limit,
readonly historyVersion: number,
readonly updateHref: string,
readonly href: string,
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
readonly integrations: AutomationIntegrationData[],
};
export type ChatAutomationEventData = {
readonly value: string,
readonly label: string,
readonly icon: Icon,
readonly group: string,
readonly inputs: TriggerInputData[],
};
export type ChatAutomationHomeData = {
readonly place: string,
readonly chat: string,
readonly chatMark: DriverMarkData | null,
readonly readerLabel: string,
readonly menuLabel: string,
readonly openChat: PageActionData,
readonly maker: string,
readonly limits: AutomationLimitsData,
};
export type ChatAutomationPlaceData = {
readonly value: string,
readonly label: string,
readonly place: string,
};
export type ChatAutomationReaderData = {
readonly automation: ChatAutomationData,
readonly shownText: string | null,
readonly canChange: boolean,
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
readonly interval: string | null,
readonly hasDefaultName: boolean,
readonly explanation: string,
readonly shownCommand: string,
readonly secretNames: string[],
readonly targetName: string | null,
readonly runsAsAgent: boolean,
readonly condition: Record<string, any>,
};
export type ChatAutomationsData = {
readonly items: ChatAutomationData[],
readonly canChange: boolean,
readonly place: string,
readonly createHref: string,
};
export type ChatDraftsData = {
readonly items: AutomationListItemData[],
readonly drafts: AutomationDraftData[],
readonly place: string,
readonly createHref: string,
readonly examples: AutomationExampleData[],
readonly examplesHref: string,
};
export type CheckDisplayData = {
readonly status: CheckStatus | null,
readonly at: string | null,
readonly label: string,
readonly output: string,
readonly reason: string,
readonly run: PageActionData | null,
readonly targetName: string | null,
};
export type CheckOutcomeData = {
readonly at: string,
readonly status: string,
readonly exitCode: number | null,
readonly reason: string,
readonly output: string,
};
export type CheckResultData = {
readonly status: CheckStatus,
readonly output: string,
readonly reason: string,
readonly exitCode: number | null,
};
export type CheckStateData = {
readonly result: CheckResultData,
readonly at: string,
readonly wasFailing: boolean,
readonly unrunCount: number,
};
export type CheckStatus = 'running' | 'passing' | 'failing' | 'could_not_run' | 'waiting';
export type CheckTriggerData = {
readonly target: string,
readonly command: string,
readonly everyMinutes: number,
readonly explanation: string,
readonly type: TriggerType,
};
export type ChosenActionData = {
readonly key: string,
readonly input: Record<string, string>,
};
export type CreateAutomationData = {
readonly title: string,
readonly place: string,
readonly trigger: TriggerData,
readonly action: ChosenActionData,
readonly limit: Limit,
readonly requestKey: string | null,
readonly integrations: Record<string, Record<string, any> | null>,
};
export type CreateAutomationDraftData = {
readonly place: string,
readonly fields: Record<string, any>,
readonly requestKey: string | null,
readonly example: string | null,
readonly sentence: string | null,
};
export type CreateExampleAutomationsData = {
readonly place: string,
readonly examples: string[],
readonly timezone: string,
};
export type DraftAskData = {
readonly href: string,
readonly inboxId: string,
};
export type DraftListFilter = 'all';
export type DraftNotice = {
readonly agentActorId: string,
readonly source: string,
readonly line: string,
};
export type DraftReceiptData = {
readonly id: string,
readonly version: number,
readonly left: string[],
readonly upcomingTriggerTimes: NextTimeData[],
};
export type DraftRunData = {
readonly at: string,
readonly status: RunStatus,
readonly label: string,
readonly reason: string | null,
};
export type DraftTriggerData = {
readonly type: TriggerType | null,
readonly localTime: string | null,
readonly timezone: string | null,
readonly repeat: RepeatData | null,
readonly phrase: string | null,
readonly actorId: string | null,
readonly source: string | null,
readonly eventKey: string | null,
readonly subject: string | null,
readonly target: string | null,
readonly command: string | null,
readonly everyMinutes: number,
readonly condition: Record<string, any>,
readonly explanation: string | null,
};
export type EventTriggerData = {
readonly key: string,
readonly subject: string | null,
readonly source: string | null,
readonly condition: Record<string, any>,
readonly type: TriggerType,
};
export type ExampleAutomation = {
readonly key: string,
readonly number: number,
readonly trigger: ChatAutomationTriggerData,
readonly listedWhen: string,
readonly shownWhen: string,
readonly icon: Icon,
readonly actionKey: string,
readonly actionLabel: string,
readonly doneLabel: string,
readonly status: AutomationStatus,
readonly nextAt: string | null,
readonly check: CheckDisplayData | null,
readonly runs: ExampleRun[],
};
export type ExampleRun = {
readonly at: string,
readonly cause: RunCause,
readonly status: RunStatus,
readonly reason: string | null,
};
export type ExampleTab = 'all' | 'code' | 'tasks' | 'reports' | 'alerts';
export type ExampleTabData = {
readonly key: ExampleTab,
readonly label: string,
};
export type ExampleTone = 'red' | 'orange' | 'yellow' | 'blue' | 'cyan' | 'violet' | 'teal' | 'green';
export type ExampleTrigger = {
readonly type: TriggerType,
};
export type Execution = {
readonly runId: string,
readonly title: string,
readonly makerId: string,
readonly automationId: string,
readonly home: undefined,
readonly action: ActionData,
};
export type FailureData = {
readonly reason: string,
};
export type HandAutomationDraftData = {
readonly timezone: string,
};
export type LatestRunData = {
readonly id: string,
readonly cause: string,
readonly status: string,
readonly scheduledAt: string,
readonly reason: string | null,
readonly receipt: string | null,
};
export type Limit = 'none' | 'once' | 'hourly' | 'daily';
export type MadeAutomationsData = {
readonly automationIds: string[],
readonly version: number,
};
export type MoveAutomationDraftData = {
readonly place: string,
};
export type NextTimeData = {
readonly at: string,
readonly isMoved: boolean,
};
export type NextTimesData = {
readonly times: NextTimeData[],
};
export type OccurrenceData = {
readonly key: string,
readonly scheduledAt: string,
readonly version: number,
readonly cause: RunCause,
readonly chain: ChainData | null,
readonly subject: string | null,
readonly checkOutput: string | null,
readonly manualCheck: boolean,
};
export type OutcomeData = {
readonly receipt: string,
};
export type ReachDecision = 'none' | 'pending' | 'approved' | 'declined';
export type RepeatData = {
readonly type: RepeatType,
readonly hours: number,
readonly minutes: number,
readonly days: number[],
readonly missedTimes: CatchUp,
readonly until: string | null,
};
export type RepeatType = 'once' | 'every_day' | 'weekdays' | 'chosen_days' | 'every_month' | 'hours' | 'minutes';
export type RestrictedAutomationData = {
readonly id: string,
readonly version: number,
readonly status: string,
};
export type RestrictedRunData = {
readonly id: string,
readonly status: string,
};
export type RunCause = 'time' | 'run_now' | 'said' | 'event' | 'check';
export type RunContinuation = {
readonly origin: undefined,
readonly version: number,
};
export type RunNowData = {
readonly requestKey: string,
};
export type RunStatus = 'waiting' | 'succeeded' | 'failed' | 'cancelled' | 'stopped' | 'skipped';
export type SaidTriggerData = {
readonly phrase: string,
readonly actorId: string | null,
readonly source: string | null,
readonly type: TriggerType,
};
export type SentenceReadingData = {
readonly asksForAutomation: boolean,
};
export type ServiceAllowance = {
readonly reference: string,
readonly version: number,
readonly allowedBy: string,
};
export type ServiceStanding = {
readonly reference: string | null,
readonly name: string,
readonly icon: Icon,
readonly state: ServiceState,
readonly hasChanges: boolean,
readonly version: number,
readonly ownerActorId: string,
readonly href: string,
readonly action: PageActionData | null,
readonly image: string | null,
};
export type ServiceState = 'connected' | 'sign_in_needed' | 'signing_in' | 'elsewhere' | 'no_answer' | 'not_connected' | 'gone';
export type SkippedTimesData = {
readonly times: number,
readonly scheduledAt: string,
readonly scheduledUntil: string,
};
export type SpokenText = {
readonly text: string,
};
export type SwitchAutomationData = {
readonly isOn: boolean,
readonly version: number,
};
export type TimeTriggerData = {
readonly localTime: string,
readonly timezone: string,
readonly repeat: RepeatData,
readonly type: TriggerType,
};
export type TriggerData = {
readonly type: TriggerType,
};
export type TriggerPluralsData = {
readonly plurals: TriggerPluralData[],
};
export type TriggerType = 'time' | 'said' | 'event' | 'check';
export type TurnedOnDraftData = {
readonly automationId: string,
readonly needsDecision: boolean,
};
export type UndoExampleAutomationsData = {
readonly automationIds: string[],
readonly version: number,
};
export type UndoneAutomationsData = {
readonly deletedCount: number,
readonly keptTitles: string[],
};
export type UpdateAutomationData = {
readonly title: string,
readonly trigger: TriggerData,
readonly action: ChosenActionData,
readonly version: number,
readonly limit: Limit,
readonly integrations: Record<string, Record<string, any> | null>,
};
export type UseExampleData = {
readonly examples: AutomationExampleData[],
readonly obstacles: Record<string, string>,
readonly places: AutomationStartPlaceData[],
readonly place: string | null,
readonly createHref: string,
};
export const automatedMessageLimits = {
    "text": 20000
}
export const checkTriggerLimits = {
    "command": 4000,
    "everyMinutes": 525600,
    "explanation": 600
}
export const chosenActionLimits = {
    "key": 100
}
export const createAutomationDraftLimits = {
    "requestKey": 100,
    "example": 40,
    "sentence": 1000
}
export const createAutomationLimits = {
    "title": 120,
    "requestKey": 100
}
export const createExampleAutomationsLimits = {
    "examples": 50
}
export const eventTriggerLimits = {
    "key": 80,
    "subject": 100
}
export const runNowLimits = {
    "requestKey": 100
}
export const saidTriggerLimits = {
    "phrase": 80,
    "actorId": 64
}
export const undoExampleAutomationsLimits = {
    "automationIds": 50
}
export const updateAutomationLimits = {
    "title": 120
}
