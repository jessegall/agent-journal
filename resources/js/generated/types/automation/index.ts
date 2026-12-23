import { CauseData } from '../core';
export type ActionData = {
readonly key: string,
readonly input: Record<string, string>,
readonly recipientId: string,
};
export type ActionDescriptionData = {
readonly label: string,
readonly doneLabel: string,
readonly needsText: boolean,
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
};
export type AutomationStatus = 'on' | 'off' | 'needs_you' | 'done';
export type CatchUp = 'only-last' | 'every-one';
export type ChosenActionData = {
readonly key: string,
readonly input: Record<string, string>,
};
export type CreateAutomationData = {
readonly title: string,
readonly place: string,
readonly trigger: TriggerData,
readonly action: ChosenActionData,
};
export type Execution = {
readonly runId: string,
readonly title: string,
readonly makerId: string,
readonly place: undefined,
readonly action: ActionData,
};
export type FailureData = {
readonly reason: string,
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
readonly cause: CauseData | null,
};
export type OutcomeData = {
readonly receipt: string,
};
export type RepeatData = {
readonly type: RepeatType,
readonly hours: number,
readonly days: number[],
readonly missedTimes: CatchUp,
readonly until: string | null,
};
export type RepeatType = 'once' | 'every_day' | 'weekdays' | 'chosen_days' | 'every_month' | 'hours';
export type RunStatus = 'waiting' | 'succeeded' | 'failed' | 'cancelled' | 'stopped' | 'skipped';
export type SaidTriggerData = {
readonly phrase: string,
readonly actorId: string | null,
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
export type TriggerType = 'time' | 'said';
export type UpdateAutomationData = {
readonly title: string,
readonly trigger: TriggerData,
readonly action: ChosenActionData,
readonly version: number,
};
