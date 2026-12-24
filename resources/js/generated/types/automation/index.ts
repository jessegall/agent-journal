import { PageActionData, Icon, IconStatus, MenuReferenceData, PageComponentData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData, CreationFieldData, CreationOptionData, ChainData } from '../core';
import { ChatPanelData } from '../chat';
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
};
export type AutomateMessageMenuActionData = {
readonly phrase: string,
readonly speakerId: string | null,
readonly place: string,
readonly panelHref: string,
type: string,
};
export type AutomatedMessageData = {
readonly text: string,
readonly to: string | null,
};
export type AutomationHistoryData = {
readonly runs: AutomationRunItemData[],
readonly runNow: PageActionData | null,
};
export type AutomationListFilter = 'all' | 'on' | 'off' | 'done' | 'needs_you';
export type AutomationListItemData = {
readonly checkedAt: string | null,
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
export type AutomationOfferData = {
readonly place: string,
readonly panelHref: string,
readonly actions: string[],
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
readonly runs: AutomationRunResource[] | null,
};
export type AutomationRunItemData = {
readonly id: string,
readonly at: string,
readonly until: string | null,
readonly startedAt: string | null,
readonly cause: string,
readonly outcome: string,
readonly hasFailed: boolean,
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
export type AutomationStatus = 'on' | 'off' | 'needs_you' | 'done';
export type AutomationsCard = {
automations: ChatAutomationsData,
panel: ChatPanelData,
};
export type AutomationsIndexPage = {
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
export type AutomationsPageLayout = {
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
export type BoundedCheck = {
readonly word: string,
};
export type CatchUp = 'only-last' | 'every-one';
export type ChatAutomationActionData = {
readonly value: string,
readonly label: string,
readonly needsText: boolean,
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
readonly automations: ChatAutomationsData,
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
readonly canChange: boolean,
readonly place: string,
readonly createHref: string,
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
};
export type EventTriggerData = {
readonly key: string,
readonly subject: string | null,
readonly source: string | null,
readonly type: TriggerType,
};
export type Execution = {
readonly runId: string,
readonly title: string,
readonly makerId: string,
readonly home: undefined,
readonly action: ActionData,
};
export type FailureData = {
readonly reason: string,
};
export type Limit = 'none' | 'once' | 'hourly' | 'daily';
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
readonly days: number[],
readonly missedTimes: CatchUp,
readonly until: string | null,
};
export type RepeatType = 'once' | 'every_day' | 'weekdays' | 'chosen_days' | 'every_month' | 'hours';
export type RunCause = 'time' | 'run_now' | 'said' | 'event' | 'check';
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
export type SkippedTimesData = {
readonly times: number,
readonly scheduledAt: string,
readonly scheduledUntil: string,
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
export type TriggerType = 'time' | 'said' | 'event' | 'check';
export type UpdateAutomationData = {
readonly title: string,
readonly trigger: TriggerData,
readonly action: ChosenActionData,
readonly version: number,
readonly limit: Limit,
};
