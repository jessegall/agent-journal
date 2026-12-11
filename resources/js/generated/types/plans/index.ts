import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreatePhaseData = {
readonly title: string,
readonly goal: string,
};
export type CreatePlanData = {
readonly title: string,
readonly brief: string,
};
export type PhaseResource = {
readonly id: string,
readonly planId: string,
readonly position: number,
readonly title: string,
readonly goal: string,
readonly taskIds: string[],
};
export type PhaseTaskResource = {
readonly id: string,
readonly phaseId: string,
readonly taskId: string,
readonly position: number,
};
export type PlanResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly brief: string,
readonly status: PlanStatus,
};
export type PlanShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type PlanStatus = 'draft' | 'started' | 'completed' | 'cancelled';
export type PlanStatusAction = 'start' | 'finish' | 'cancel';
export type PlansIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type PlansPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdatePlanData = {
readonly title?: string,
readonly brief?: string,
readonly status?: PlanStatus,
};
