import { ListPageItemData, ProjectExportAttemptData, ProjectChoiceData, ListPageLayoutData, RepositoryAccountData } from '../core';
import { AccountListData } from '../accounts';
export type AccountsPage = {
title: string,
line: string,
addLabel: string,
continueChoice: string,
continueLabel: string,
skipLabel: string,
backChoice: string,
backLabel: string,
accountItems: ListPageItemData[],
addForm: AccountListData,
readonly cursor: SetupCursorData,
};
export type LocalCommandPage = {
title: string,
line: string,
instructions: string[],
issueLabel: string,
waitingLine: string,
connectingLine: string,
expiredLine: string,
backChoice: string,
repositoryChoice: string,
repositoryLabel: string,
backLabel: string,
awaitedAttempt?: ProjectExportAttemptData,
readonly cursor: SetupCursorData,
};
export type MachineFolderPage = {
title: string,
line: string,
backChoice: string,
repositoryChoice: string,
repositoryLabel: string,
commandChoice: string,
backLabel: string,
readonly cursor: SetupCursorData,
};
export type ProjectsConnectedPage = {
title: string,
line: string,
anotherChoice: string,
anotherLabel: string,
continueChoice: string,
continueLabel: string,
projectChoices: ProjectChoiceData[],
readonly cursor: SetupCursorData,
};
export type ReadyPage = {
title: string,
line: string,
finishLabel: string,
readonly cursor: SetupCursorData,
};
export type RepositoryPage = {
title: string,
line: string,
cloneLabel: string,
backChoice: string,
backLabel: string,
commandChoice: string,
githubAccount: RepositoryAccountData,
readonly cursor: SetupCursorData,
};
export type SetupCursorData = {
readonly runId: string,
readonly revision: number,
readonly stepKey: string,
readonly setupTitle: string,
readonly position: number,
readonly stepCount: number,
readonly dismissLabel: string,
};
export type SetupRunResource = {
readonly id: string,
readonly setupKey: string,
readonly stepKey: string,
readonly status: SetupStatus,
readonly revision: number,
readonly generation: number,
readonly restartedAt: string | null,
readonly dismissedAt: string | null,
readonly completedAt: string | null,
};
export type SetupStatus = 'open' | 'dismissed' | 'completed';
export type SetupsPage = {
layout: ListPageLayoutData,
};
export type WelcomePage = {
title: string,
line: string,
choice: string,
choiceLabel: string,
readonly cursor: SetupCursorData,
};
