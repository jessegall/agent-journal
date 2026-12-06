import { ListPageLayoutData } from '../core';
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
readonly id: string,
readonly projectId: string | null,
readonly name: string,
readonly summary: string,
readonly version: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
readonly id: string,
readonly sequenceId: string | null,
readonly name: string,
readonly currentStep: number,
readonly status: SequenceRunStatus,
readonly actorType: string | null,
readonly actorId: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
numberGroupId: string,
number: number,
};
export type SequenceRunStatus = 'running' | 'finished' | 'cancelled';
export type SequenceRunsPage = {
readonly run?: SequenceRunItem,
layout: ListPageLayoutData,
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
readonly chosen?: SequenceDetail,
readonly editor?: SequenceEditorSectionData,
layout: ListPageLayoutData,
title?: string | null,
};
