import { AgentFocusResource, NumberGroupResource, ProjectResource, ListResultsData, ListFrameData, ListFiltersData, PageComponentData, ReaderPage, ChildPageTabData, AssignmentData, AgentHeaderData, PageActionSetData, AgentSheetData } from '../core';
import { CommentList } from '../comments';
import { AgentRecordListData, AgentItemPageData } from '../agents';
export type AgentTasksPage = {
list: AgentRecordListData,
records: AgentItemPageData,
agent: AgentHeaderData,
liveSessionId: string | null,
actions: PageActionSetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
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
brief: string,
task: TaskHeaderData,
actions: TaskActionsData,
dependencies: TaskDependenciesData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type TaskBriefPage = {
brief: string,
task: TaskHeaderData,
actions: TaskActionsData,
dependencies: TaskDependenciesData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type TaskCommentsPage = {
comments: CommentList,
task: TaskHeaderData,
actions: TaskActionsData,
dependencies: TaskDependenciesData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type TaskDependenciesData = {
readonly waitsFor: TaskDependencyItemData[],
readonly holdsUp: TaskDependencyItemData[],
};
export type TaskDependenciesPage = {
waitActions: TaskDependencyActionsData,
task: TaskHeaderData,
actions: TaskActionsData,
dependencies: TaskDependenciesData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type TaskDependencyActionsData = {
readonly canEdit: boolean,
readonly canSkip: boolean,
readonly choices: TaskDependencyChoiceData[],
readonly reason?: string,
};
export type TaskDependencyChange = 'added' | 'removed' | 'skipped';
export type TaskDependencyChoiceData = {
readonly number: string,
readonly title: string,
readonly status: TaskStatus,
};
export type TaskDependencyHistoryResource = {
readonly id: string,
readonly taskDependencyId: string,
readonly change: TaskDependencyChange,
readonly actorType: string,
readonly actorId: string,
readonly reason: string | null,
readonly createdAt: string,
readonly dependency?: TaskDependencyResource,
};
export type TaskDependencyItemData = {
readonly type: TaskDependencyTargetType,
readonly isSatisfied: boolean,
readonly number?: string,
readonly title?: string,
readonly status?: TaskStatus,
readonly skippedAt?: string,
readonly skippedBy?: string,
readonly skipReason?: string,
};
export type TaskDependencyPair = {
readonly dependentTaskId: string,
readonly prerequisiteTaskId: string,
};
export type TaskDependencyResource = {
readonly id: string,
readonly createdByType: string,
readonly createdById: string,
readonly skippedAt: string | null,
readonly skippedByType: string | null,
readonly skippedById: string | null,
readonly skipReason: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly history: TaskDependencyHistoryResource[],
};
export type TaskDependencyTargetType = 'task' | 'removed' | 'hidden';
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
readonly selectedId?: string,
readonly suggestion?: TaskGraphSuggestion,
readonly destinations?: TaskGraphDestination,
};
export type TaskGraphDestination = {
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
export type TaskHeaderData = {
readonly page: ReaderPage,
readonly tabs: ChildPageTabData[],
readonly number: string,
readonly title: string,
readonly status: TaskStatus,
readonly revision: number,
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
export type TaskHistoryEntryResource = {
id: string,
actorType: string,
actorId: string,
text: string | null,
sequence: number,
runNumber: number | null,
createdAt: string,
fromState: TaskStatus,
toState: TaskStatus,
readonly taskId: string,
readonly taskRunId: string | null,
readonly task?: TaskResource,
readonly taskRun?: TaskRunResource,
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
id: string,
actorType: string,
actorId: string,
text: string,
sequence: number,
runNumber: number,
createdAt: string,
readonly taskId: string,
readonly taskRunId: string,
readonly task?: TaskResource,
readonly taskRun?: TaskRunResource,
};
export type TaskLogsData = {
readonly newest: TaskStreamPageData,
};
export type TaskLogsPage = {
logs: TaskLogsData,
olderLogs: TaskStreamPageData,
foundLog: SelectedTaskLogData | null,
task: TaskHeaderData,
actions: TaskActionsData,
dependencies: TaskDependenciesData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type TaskProofData = {
id: string,
operation: string,
runNumber: number,
authorType: string,
authorId: string,
processRunId: string,
registeredAt: string,
readonly receiptId?: string,
readonly outcome?: string,
readonly boundAt?: string,
};
export type TaskProofsData = {
readonly after: string | null,
readonly proofs: TaskProofData[],
readonly nextAfter: string | null,
};
export type TaskProofsPage = {
proofs: TaskProofsData,
task: TaskHeaderData,
actions: TaskActionsData,
dependencies: TaskDependenciesData,
tab: string,
tabComponent: PageComponentData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type TaskResource = {
readonly status: TaskStatus,
readonly runNumber: number,
readonly resultNote: string | null,
readonly blockReason: string | null,
readonly cancelReason: string | null,
readonly agentFocuses: AgentFocusResource[],
readonly dependentWaits: TaskDependencyResource[],
readonly historyEntries: TaskHistoryEntryResource[],
readonly logEntries: TaskLogEntryResource[],
readonly numberGroup?: NumberGroupResource,
readonly openStartWaits: TaskStartWaitResource[],
readonly project?: ProjectResource,
readonly runs: TaskRunResource[],
readonly startWaits: TaskStartWaitResource[],
readonly startWaitsForReview: TaskStartWaitResource[],
readonly verifications: TaskVerificationResource[],
readonly waits: TaskDependencyResource[],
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
readonly task?: TaskResource,
readonly taskHistoryEntries: TaskHistoryEntryResource[],
readonly taskLogEntries: TaskLogEntryResource[],
readonly taskVerifications: TaskVerificationResource[],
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
readonly task?: TaskResource,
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
export type TaskVerificationResource = {
id: string,
operation: string,
runNumber: number,
processRunId: string,
outcome: string | null,
boundAt: string | null,
callerType: string,
callerId: string,
resultReceiptId: string | null,
createdAt: string,
readonly taskId: string,
readonly taskRunId: string,
readonly task?: TaskResource,
readonly taskRun?: TaskRunResource,
};
export type TasksIndexPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type TasksPageLayout = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
