import { NumberGroupResource, ProjectResource, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type SequenceDetail = {
readonly id: string,
readonly name: string,
readonly summary: string,
readonly steps: SequenceStepData[],
};
export type SequenceEditorSectionData = {
readonly name: string,
readonly steps: SequenceStepData[],
readonly saveAddress: string,
readonly method: unknown,
readonly cancelAddress: string,
readonly version?: string,
readonly draftedBy?: string,
};
export type SequenceResource = {
readonly projectId: string | null,
readonly name: string,
readonly summary: string,
readonly version: number,
readonly project?: ProjectResource,
readonly runs: SequenceRunResource[],
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type SequenceRunItem = {
readonly id: string,
readonly number: number,
readonly name: string,
readonly status: SequenceRunStatus,
readonly currentStep: number,
readonly steps: string[],
};
export type SequenceRunResource = {
readonly sequenceId: string | null,
readonly name: string,
readonly currentStep: number,
readonly status: SequenceRunStatus,
readonly actorType: string | null,
readonly actorId: string | null,
readonly numberGroup?: NumberGroupResource,
readonly sequence?: SequenceResource,
numberGroupId: string,
number: number,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type SequenceRunStatus = 'running' | 'finished' | 'cancelled';
export type SequenceRunsPage = {
readonly run?: SequenceRunItem,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type SequenceStepData = {
readonly id: string,
readonly title: string,
readonly runsWhen: string,
readonly doneWhen: string,
readonly conditionScript: string | null,
readonly actionScript: string | null,
};
export type SequencesPage = {
readonly selected?: SequenceDetail,
readonly editor?: SequenceEditorSectionData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
