import { ListPageLayoutData, PageComponentData, ReaderPage, ChildPageTabData, AssignmentData, AgentPageTargetData, AgentSheetData } from '../core';
import { CommentList } from '../comments';
import { AgentRecordListData, AgentItemPageData } from '../agents';
export type AgentTasksInput = {
readonly agentId: string,
};
export type AgentTasksPage = {
list: AgentRecordListData,
records: AgentItemPageData,
target: AgentPageTargetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type SelectedTaskLogData = {
readonly entry: TaskStreamEntryData | null,
};
export type TaskActionsData = {
readonly offersStart: boolean,
readonly canStart: boolean,
readonly canBlock: boolean,
readonly canCancel: boolean,
readonly canFinish: boolean,
readonly runNumber: number,
readonly startReason?: string,
};
export type TaskBriefExcerpt = {
readonly text?: string,
readonly isGone: boolean,
};
export type TaskBriefExcerptPage = {
excerpt: TaskBriefExcerpt,
target: TaskPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type TaskBriefPage = {
target: TaskPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type TaskCheckResource = {
readonly id: string,
readonly taskId: string,
readonly taskRunId: string,
readonly runNumber: number,
readonly operation: string,
readonly callerType: string,
readonly callerId: string,
readonly processRunId: string,
readonly resultReceiptId: string | null,
readonly outcome: string | null,
readonly createdAt: string,
readonly boundAt: string | null,
};
export type TaskCommentsPage = {
comments: CommentList,
target: TaskPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type TaskFiltersData = {
readonly q: string | null,
readonly page: number,
readonly state?: TaskStateGroup,
readonly holder: TaskHolderChoice,
readonly task?: string,
};
export type TaskGraph = {
readonly planId: string,
readonly version: string,
readonly nodes: TaskGraphNode[],
readonly edges: TaskGraphEdge[],
readonly returnAddress: string,
readonly selectedId?: string,
readonly suggestion?: TaskGraphSuggestion,
readonly destinations?: TaskGraphDestinations,
};
export type TaskGraphDestinations = {
readonly suggest?: string,
readonly apply?: string,
readonly undo?: string,
};
export type TaskGraphEdge = {
readonly prerequisiteId: string,
readonly dependentId: string,
readonly isSatisfied: boolean,
};
export type TaskGraphNode = {
readonly id: string,
readonly number: number,
readonly title: string,
readonly status: TaskStatus,
readonly address: string,
readonly canEditWaits: boolean,
readonly reason?: string,
};
export type TaskGraphSuggestion = {
readonly baseVersion: string,
readonly edges: TaskGraphEdge[],
};
export type TaskHistoryEntryResource = {
readonly id: string,
readonly taskId: string,
readonly taskRunId: string | null,
readonly runNumber: number | null,
readonly actorType: string,
readonly actorId: string,
readonly fromState: TaskStatus,
readonly toState: TaskStatus,
readonly text: string | null,
readonly sequence: number,
readonly createdAt: string,
};
export type TaskHolderChoice = 'any' | 'unassigned' | 'mine';
export type TaskItem = {
readonly id: string,
readonly number: number,
readonly title: string,
readonly status: TaskStatus,
readonly focusedBy: string | null,
readonly project: string | null,
};
export type TaskListFilter = 'open' | 'done' | '';
export type TaskListView = {
readonly items: TaskItem[],
readonly total: number,
readonly page: number,
readonly lastPage: number,
};
export type TaskLogEntryResource = {
readonly id: string,
readonly taskId: string,
readonly taskRunId: string,
readonly runNumber: number,
readonly actorType: string,
readonly actorId: string,
readonly text: string,
readonly sequence: number,
readonly createdAt: string,
};
export type TaskLogsData = {
readonly newest: TaskStreamPageData,
};
export type TaskLogsPage = {
logs: TaskLogsData,
olderLogs: TaskStreamPageData,
selectedLog: SelectedTaskLogData | null,
target: TaskPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type TaskPageTargetData = {
readonly page: ReaderPage,
readonly tabs: ChildPageTabData[],
readonly waits: TaskWaitsData,
readonly number: string,
readonly title: string,
readonly status: TaskStatus,
readonly revision: number,
readonly brief: string,
readonly briefHtml: string,
readonly actions: TaskActionsData,
readonly label: string,
readonly planLabel?: string,
readonly holder?: AssignmentData,
readonly latestRun?: number,
readonly runningNow?: TaskRunnerData,
readonly focusedBy?: string,
readonly blockReason?: string,
readonly resultNote?: string,
readonly cancelReason?: string,
};
export type TaskProofData = {
readonly id: string,
readonly operation: string,
readonly runNumber: number,
readonly authorType: string,
readonly authorId: string,
readonly processRunId: string,
readonly registeredAt: string,
readonly receiptId?: string,
readonly outcome?: string,
readonly boundAt?: string,
};
export type TaskProofsData = {
readonly after: string | null,
readonly proofs: TaskProofData[],
readonly nextAfter?: string,
};
export type TaskProofsPage = {
proofs: TaskProofsData,
target: TaskPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type TaskResource = {
readonly id: string,
readonly numberGroupId: string,
readonly number: number,
readonly title: string,
readonly brief: string,
readonly creatorType: string,
readonly creatorId: string,
readonly revision: number,
readonly status: TaskStatus,
readonly runNumber: number,
readonly resultNote: string | null,
readonly blockReason: string | null,
readonly cancelReason: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly projectId: string,
};
export type TaskRunResource = {
readonly id: string,
readonly taskId: string,
readonly runNumber: number,
readonly startedByType: string,
readonly startedById: string,
readonly status: TaskRunStatus,
readonly outcome: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type TaskRunStatus = 'running' | 'finished';
export type TaskRunnerData = {
readonly actorType: string,
readonly actorId: string,
readonly actorLabel: string | null,
};
export type TaskStartWaitEnd = 'started' | 'task_ended' | 'abandoned' | 'superseded';
export type TaskStartWaitResource = {
readonly id: string,
readonly taskId: string,
readonly version: number,
readonly endReason: TaskStartWaitEnd | null,
readonly endedAt: string | null,
};
export type TaskStateGroup = 'open' | 'done';
export type TaskStatus = 'open' | 'started' | 'blocked' | 'finished' | 'cancelled';
export type TaskStreamEntryData = {
readonly id: string,
readonly type: TaskStreamEntryType,
readonly at: string,
readonly actorType: string,
readonly actorId: string,
readonly runNumber?: number,
readonly text?: string,
readonly fromStatus?: TaskStatus,
readonly toStatus?: TaskStatus,
};
export type TaskStreamEntryType = 'change' | 'log';
export type TaskStreamPageData = {
readonly before: string,
readonly entries: TaskStreamEntryData[],
readonly olderBefore?: string,
};
export type TaskTextLimit = 240 | 8000;
export type TaskWaitActionsData = {
readonly canEdit: boolean,
readonly canSkip: boolean,
readonly choices: TaskWaitChoiceData[],
readonly reason?: string,
};
export type TaskWaitChange = 'added' | 'removed' | 'skipped';
export type TaskWaitChoiceData = {
readonly number: string,
readonly title: string,
readonly status: TaskStatus,
};
export type TaskWaitHistoryResource = {
readonly id: string,
readonly taskWaitId: string,
readonly change: TaskWaitChange,
readonly actorType: string,
readonly actorId: string,
readonly reason: string | null,
readonly createdAt: string,
};
export type TaskWaitItemData = {
readonly type: TaskWaitTargetType,
readonly isSatisfied: boolean,
readonly number?: string,
readonly title?: string,
readonly status?: TaskStatus,
readonly skippedAt?: string,
readonly skippedBy?: string,
readonly skipReason?: string,
};
export type TaskWaitResource = {
readonly id: string,
readonly createdByType: string,
readonly createdById: string,
readonly skippedAt: string | null,
readonly skippedByType: string | null,
readonly skippedById: string | null,
readonly skipReason: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type TaskWaitTargetType = 'task' | 'removed' | 'hidden';
export type TaskWaitsData = {
readonly waitsFor: TaskWaitItemData[],
readonly holdsUp: TaskWaitItemData[],
};
export type TaskWaitsPage = {
waitActions: TaskWaitActionsData,
target: TaskPageTargetData,
tab: string,
tabComponent: PageComponentData,
layout: ListPageLayoutData,
title?: string | null,
};
export type TasksIndexPage = {
layout: ListPageLayoutData,
title?: string | null,
};
export type TasksPageLayout = {
layout: ListPageLayoutData,
title?: string | null,
};
