import { NumberGroupResource, ProjectResource, ListResultsData, ListFrameData, ListFiltersData, PageComponentData, ChildPageTabData, ReaderPage, AssignmentData } from '../core';
import { TaskGraphSuggestion, TaskGraph, TaskStatus, TaskDependencyPair } from '../tasks';
export type PhaseHeadingData = {
readonly number: string,
readonly title: string,
readonly revision: number,
readonly isCurrent: boolean,
finishedTasks: number,
cancelledTasks: number,
totalTasks: number,
};
export type PhaseResource = {
readonly planId: string,
readonly title: string,
readonly revision: number,
readonly numberGroup?: NumberGroupResource,
readonly plan?: PlanResource,
readonly project?: ProjectResource,
readonly verifications: PhaseVerificationResource[],
blockedTasks: number,
startedTasks: number,
projectId: string,
numberGroupId: string,
number: number,
id: string,
createdAt: string | null,
updatedAt: string | null,
finishedTasks: number,
cancelledTasks: number,
totalTasks: number,
};
export type PhaseTaskData = {
readonly number: string,
readonly title: string,
readonly status: TaskStatus,
readonly stateLabel: string,
readonly hasWaits: boolean,
readonly url: string,
};
export type PhaseTaskPageData = {
readonly phase: string,
readonly revision: number,
readonly isRevisionChanged: boolean,
readonly after: string,
readonly records: PhaseTaskData[],
readonly nextAfter?: string,
};
export type PhaseVerificationData = {
readonly operation: string,
readonly outcome: string,
readonly recordedAt: string,
readonly isAfterLastChange: boolean,
};
export type PhaseVerificationResource = {
readonly id: string,
readonly phaseId: string,
readonly operation: string,
readonly outcome: string,
readonly actorType: string,
readonly actorId: string,
readonly recordedAt: string,
readonly phase?: PhaseResource,
};
export type PlanCardData = {
id: string,
number: string,
title: string,
type: PlanType,
status: PlanStatus,
isFocused: boolean,
readonly isReadyToFinish: boolean,
readonly phase?: string,
readonly holder?: AssignmentData,
readonly start?: StartPlanData,
finishedTasks: number,
cancelledTasks: number,
totalTasks: number,
};
export type PlanFiltersData = {
readonly q: string | null,
readonly page: number,
readonly plan?: string,
readonly state?: PlanStateGroup,
};
export type PlanGraphChangeResource = {
readonly id: string,
readonly planId: string,
readonly actorType: string,
readonly actorId: string,
readonly suggestion: TaskGraphSuggestion | null,
readonly undo: PlanGraphUndo | null,
readonly expiresAt: string,
readonly plan?: PlanResource,
};
export type PlanGraphPage = {
graph: TaskGraph,
target: PlanPageTargetData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type PlanGraphUndo = {
readonly version: string,
readonly added: TaskDependencyPair[],
readonly removed: TaskDependencyPair[],
};
export type PlanOutlineData = {
readonly phases: PhaseHeadingData[],
readonly phasesAfter: string,
readonly nextPhasesAfter?: string,
};
export type PlanPageTargetData = {
readonly card: PlanCardData,
readonly tabs: ChildPageTabData[],
};
export type PlanPhasePage = {
target: PlanPhasePageTargetData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type PlanPhasePageTargetData = {
readonly planNumber: string,
readonly planTitle: string,
readonly number: string,
readonly title: string,
readonly isCurrent: boolean,
readonly canRunVerifications: boolean,
readonly verificationReceipt?: PhaseVerificationData,
finishedTasks: number,
cancelledTasks: number,
totalTasks: number,
};
export type PlanResource = {
readonly type: PlanType,
readonly status: PlanStatus,
readonly finishNote: string | null,
readonly cancelReason: string | null,
readonly currentApproval?: PlanReviewEditionResource,
readonly graphChanges: PlanGraphChangeResource[],
readonly latestApproval?: PlanReviewEditionResource,
readonly latestReview?: PlanReviewEditionResource,
readonly numberGroup?: NumberGroupResource,
readonly phases: PhaseResource[],
readonly project?: ProjectResource,
readonly requestedReview?: PlanReviewEditionResource,
readonly reviewEditions: PlanReviewEditionResource[],
blockedTasks: number,
startedTasks: number,
creatorType: string,
creatorId: string,
projectId: string,
numberGroupId: string,
number: number,
id: string,
createdAt: string | null,
updatedAt: string | null,
title: string,
brief: string,
revision: number,
finishedTasks: number,
cancelledTasks: number,
totalTasks: number,
};
export type PlanReviewData = {
readonly canRequest: boolean,
readonly canCancelReview: boolean,
readonly canDecide: boolean,
readonly canCancel: boolean,
readonly canFinish: boolean,
readonly revision: number,
readonly work: PlanWorkPreviewData,
readonly reviewNumber: number | null,
readonly receipt?: PlanReviewReceiptData,
readonly changesRequested?: PlanReviewReceiptData,
};
export type PlanReviewEditionResource = {
readonly id: string,
readonly planId: string,
readonly number: number,
readonly requestedByType: string,
readonly requestedById: string,
readonly planRevision: number,
readonly status: PlanReviewStatus,
readonly decidedByType: string | null,
readonly decidedById: string | null,
readonly decidedAt: string | null,
readonly decisionReason: string | null,
readonly decisionRequestKey: string | null,
readonly isHistorical: boolean,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly plan?: PlanResource,
};
export type PlanReviewReceiptData = {
readonly editionNumber: number,
readonly decidedByType: string,
readonly decidedById: string,
readonly decidedAt: string,
readonly isHistorical: boolean,
readonly reason?: string,
};
export type PlanReviewStatus = 'requested' | 'approved' | 'changes_requested' | 'withdrawn';
export type PlanStateGroup = 'open' | 'waiting' | 'closed';
export type PlanStatus = 'planned' | 'reviewing' | 'started' | 'paused' | 'cancelled' | 'done';
export type PlanTaskPage = {
target: PlanTaskPageTargetData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type PlanTaskPageTargetData = {
readonly planNumber: string,
readonly planUrl: string,
readonly taskUrl: string,
readonly number: string,
readonly title: string,
readonly brief: string,
readonly status: TaskStatus,
};
export type PlanTasksPage = {
outline: PlanTasksTabData,
phaseHeadings: PlanOutlineData,
target: PlanPageTargetData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type PlanTasksTabData = {
reader: ReaderPage,
readonly card: PlanCardData,
readonly isInsideResults: boolean,
readonly brief: string,
readonly review?: PlanReviewData,
};
export type PlanTextLimit = 240 | 20000 | 8000;
export type PlanType = 'build' | 'fix' | 'research' | 'cleanup';
export type PlanWorkPreviewData = {
readonly canAssign: boolean,
readonly phaseCount: number,
readonly taskCount: number,
readonly movingTasks: number,
readonly stayingTasks: number,
readonly isOverLimit: boolean,
readonly recipients: PlanWorkRecipientData[],
};
export type PlanWorkRecipientData = {
readonly type: string,
readonly id: string,
readonly name: string,
};
export type PlansIndexPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type PlansPageLayout = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type StartPlanData = {
readonly planId: string,
readonly planNumber: string,
};
