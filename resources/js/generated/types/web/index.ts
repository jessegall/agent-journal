import { DraftQuestionData, Icon, ProjectConnectionText, PageActionData, DriverLookData, ProjectData } from '../core';
import { NotificationPage } from '../shell';
import { EligibleAccountsData } from '../accounts';
export type AgentToolCallDetailData = {
readonly arguments: string,
readonly reply: string,
};
export type AgentToolCallInput = {
readonly agentId: string,
readonly callId: string,
};
export type AgentToolCallListItemData = {
readonly id: string,
readonly tool: string,
readonly outcome: string,
readonly isRefused: boolean,
readonly milliseconds: number,
readonly calledAt: string,
};
export type AgentToolCallsData = {
readonly agentName: string,
readonly items: AgentToolCallListItemData[],
};
export type AgentToolCallsInput = {
readonly agentId: string,
};
export type AppContextData = {
installation?: InstallationData,
viewer?: ViewerData,
shell?: ShellData,
update?: InstallationUpdateNoticeData,
notificationHead?: NotificationPage,
drivers?: DriverLookData[],
startAccounts?: EligibleAccountsData[],
navigation?: NavigationData,
navigationCounts?: NavigationCountsData,
projects?: ProjectData[],
selectedProject?: string | null,
recoveryId?: string,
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
readonly host: string,
readonly isHosted: boolean,
readonly isDevelopment: boolean,
readonly projectConnection: ProjectConnectionText,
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
readonly isInvalid: boolean,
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
export type ReadReceiptSectionData = {
readonly targetKey: string,
readonly targetId: string,
};
export type RecoveryRefusalSectionData = {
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
readonly filterLabel: string,
readonly filterActiveLabel: string,
readonly searchInLabel: string,
readonly allRecordsLabel: string,
readonly searchingOnlyLabel: string,
readonly removeFilterLabel: string,
readonly filteredPlaceholder: string,
readonly searchHint: string,
readonly commandsLabel: string,
readonly keyboardHelpLabel: string,
readonly expandSidebar: string,
readonly collapseSidebar: string,
readonly accountLabel: string,
readonly pagesLabel: string,
readonly ownerLabel: string,
readonly memberLabel: string,
readonly schemeLabel: string,
readonly schemes: Record<string, string>,
readonly fullScreenLabel: string,
readonly focusModeLabel: string,
readonly leaveFocusModeLabel: string,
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
