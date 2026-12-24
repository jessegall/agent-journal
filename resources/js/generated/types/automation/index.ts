import { PageActionData, Icon, IconStatus, MenuReferenceData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData, ChainData } from '../core';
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
