import { ListPageLayoutData, PageComponentData, ChildPageTabData, ReaderPage, AssignmentData } from '../core';
import { TaskGraph, TaskStatus } from '../tasks';
export type PhaseCheckData = {
readonly operation: string,
readonly outcome: string,
readonly recordedAt: string,
readonly isAfterLastChange: boolean,
};
export type PhaseCheckResource = {
readonly id: string,
readonly phaseId: string,
readonly operation: string,
readonly outcome: string,
readonly actorType: string,
readonly actorId: string,
readonly recordedAt: string,
};
export type PhaseHeadingData = {
readonly number: string,
readonly title: string,
readonly revision: number,
readonly finishedTasks: number,
readonly cancelledTasks: number,
readonly totalTasks: number,
readonly isCurrent: boolean,
};
export type PhaseResource = {
readonly id: string,
readonly planId: string,
readonly projectId: string,
readonly numberGroupId: string,
readonly number: number,
readonly title: string,
readonly revision: number,
readonly totalTasks: number,
readonly finishedTasks: number,
readonly cancelledTasks: number,
readonly blockedTasks: number,
readonly startedTasks: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
export type PlanCardData = {
readonly id: string,
readonly number: string,
readonly title: string,
readonly type: PlanType,
readonly status: PlanStatus,
readonly isFocused: boolean,
readonly finishedTasks: number,
readonly cancelledTasks: number,
readonly totalTasks: number,
readonly isReadyToFinish: boolean,
readonly phase?: string,
readonly holder?: AssignmentData,
readonly start?: StartPlanData,
};
export type PlanFiltersData = {
readonly q: string | null,
readonly page: number,
readonly plan?: string,
readonly state?: PlanStateGroup,
};
export type PlanGraphPage = {
graph: TaskGraph,
target: PlanPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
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
phaseTasks: Record<string, PhaseTaskPageData>,
layout: ListPageLayoutData,
title?: string | null,
};
export type PlanPhasePageTargetData = {
readonly planNumber: string,
readonly planTitle: string,
readonly number: string,
readonly title: string,
readonly finishedTasks: number,
readonly cancelledTasks: number,
readonly totalTasks: number,
readonly isCurrent: boolean,
readonly canRunChecks: boolean,
readonly checkReceipt?: PhaseCheckData,
};
export type PlanResource = {
readonly id: string,
readonly numberGroupId: string,
readonly number: number,
readonly projectId: string,
readonly title: string,
readonly brief: string,
readonly creatorType: string,
readonly creatorId: string,
readonly revision: number,
readonly type: PlanType,
readonly status: PlanStatus,
readonly finishNote: string | null,
readonly cancelReason: string | null,
readonly totalTasks: number,
readonly finishedTasks: number,
readonly cancelledTasks: number,
readonly blockedTasks: number,
readonly startedTasks: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
layout: ListPageLayoutData,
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
phaseTasks: Record<string, PhaseTaskPageData>,
target: PlanPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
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
layout: ListPageLayoutData,
title?: string | null,
};
export type PlansPageLayout = {
layout: ListPageLayoutData,
title?: string | null,
};
export type StartPlanData = {
readonly planId: string,
readonly planNumber: string,
};
