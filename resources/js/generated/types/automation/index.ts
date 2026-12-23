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
readonly trigger: TimeTriggerData,
readonly action: ActionData,
readonly nextAt: string | null,
readonly version: number,
readonly createdAt: string,
readonly updatedAt: string,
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
};
export type AutomationStatus = 'on' | 'off' | 'needs_you' | 'done';
export type ChosenActionData = {
readonly key: string,
readonly input: Record<string, string>,
};
export type CreateAutomationData = {
readonly title: string,
readonly place: string,
readonly trigger: TimeTriggerData,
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
export type OccurrenceData = {
readonly key: string,
readonly scheduledAt: string,
readonly version: number,
};
export type OutcomeData = {
readonly receipt: string,
};
export type RunStatus = 'waiting' | 'succeeded' | 'failed' | 'cancelled';
export type SwitchAutomationData = {
readonly isOn: boolean,
readonly version: number,
};
export type TimeTriggerData = {
readonly localTime: string,
readonly timezone: string,
};
export type UpdateAutomationData = {
readonly title: string,
readonly trigger: TimeTriggerData,
readonly action: ChosenActionData,
readonly version: number,
};
