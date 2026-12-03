import { DraftQuestionData, Icon, PageActionData, DriverLookData, ProjectData, ProblemSummaryData, ProblemConsoleData, ProblemHelpData, ProblemTransitionsData } from '../core';
import { EligibleAccountsData } from '../accounts';
export type AgentToolCallDetailData = {
readonly arguments: string,
readonly reply: string,
};
export type AgentToolCallInput = {
readonly agentId: string,
readonly callId: string,
};
export type AgentToolCallRowData = {
readonly id: string,
readonly tool: string,
readonly outcome: string,
readonly isRefused: boolean,
readonly milliseconds: number,
readonly calledAt: string,
};
export type AgentToolCallsData = {
readonly agentName: string,
readonly calls: AgentToolCallRowData[],
};
export type AgentToolCallsInput = {
readonly agentId: string,
};
export type AppContextData = {
readonly installation?: InstallationData,
readonly viewer?: ViewerData,
readonly shell?: ShellData,
update?: InstallationUpdateNoticeData,
toolCallsVersion?: string,
readonly drivers?: DriverLookData[],
readonly startAccounts?: EligibleAccountsData[],
readonly refusalCode?: string,
readonly navigation?: NavigationData,
readonly navigationCounts?: NavigationCountsData,
readonly projects?: ProjectData[],
readonly selectedProject?: string | null,
readonly problemSummary?: ProblemSummaryData,
readonly problemConsole?: ProblemConsoleData,
readonly problemHelp?: ProblemHelpData,
readonly problemHistory?: ProblemConsoleData,
readonly problemTransitions?: ProblemTransitionsData,
};
export type DraftQuestionsData = {
readonly questions: DraftQuestionData[],
};
export type DraftQuestionsInput = {
readonly noun: string,
};
export type DraftRepliesInput = {
readonly noun: string,
readonly replies: string[],
};
export type DraftedRecordData = {
readonly fields: Record<string, string>,
readonly agent: string,
};
export type InstallationData = {
readonly name: string,
readonly version: string,
};
export type InstallationUpdateData = {
readonly commit: string,
readonly subject: string,
readonly step: InstallationUpdateStep,
readonly startedAt: string,
readonly changedAt: string,
readonly installedCommit: string,
};
export type InstallationUpdateNoticeData = {
readonly isAvailable: boolean,
readonly current?: InstallationUpdateData,
};
export type InstallationUpdateStep = 'building' | 'installing' | 'restarting' | 'done' | 'failed-building' | 'failed-installing' | 'failed-restarting';
export type LoaderReplyData = {
readonly token: string,
readonly status: LoaderStatus,
readonly value?: undefined | undefined,
readonly errors?: Record<string, string>,
};
export type LoaderStatus = 'ok' | 'invalid' | 'unavailable';
export type LoginInput = {
readonly email: string,
readonly password: string,
readonly shouldRemember: boolean,
};
export type NavigationCountsData = {
readonly counts: Record<string, number>,
};
export type NavigationData = {
readonly items: NavigationItemData[],
readonly groups: NavigationGroupData[],
readonly current: string[],
};
export type NavigationGroupData = {
readonly key: string,
readonly label: string,
};
export type NavigationItemData = {
readonly key: string,
readonly label: string,
readonly children: NavigationItemData[],
readonly isAtBottom: boolean,
readonly isCounted: boolean,
readonly isInSidebar: boolean,
readonly icon?: Icon,
readonly url?: string,
readonly group?: string,
};
export type ReadReceiptPartData = {
readonly targetKey: string,
readonly targetId: string,
};
export type RecoveryRefusalPartData = {
readonly errorKey: string,
};
export type ShellData = {
readonly breadcrumbLabel: string,
readonly actionsLabel: string,
readonly projectsLabel: string,
readonly chooseProjectLabel: string,
readonly allProjects: string,
readonly allProjectsHint: string,
readonly searchLabel: string,
readonly searchResultsLabel: string,
readonly sourcesLabel: string,
readonly allSourcesLabel: string,
readonly chooseSourceLabel: string,
readonly sourcePlaceholder: string,
readonly searchHint: string,
readonly commandsLabel: string,
readonly keyboardHelpLabel: string,
readonly showPageNames: string,
readonly hidePageNames: string,
readonly schemeLabel: string,
readonly schemes: Record<string, string>,
readonly fullScreenLabel: string,
readonly reconnecting: string,
readonly retry: string,
readonly signOut: PageActionData,
};
export type StartReceiptData = {
readonly requestId: string,
readonly state: string,
readonly sessionId?: string | null,
readonly generation?: number | null,
readonly reasonCode?: string,
readonly explanation?: string,
readonly remedy?: string,
};
export type StartReceiptInput = {
readonly request: string,
};
export type ViewerData = {
readonly type: ViewerType,
readonly id?: string,
readonly name?: string,
readonly canShare: boolean,
};
export type ViewerType = 'guest' | 'owner' | 'inbox-member';
