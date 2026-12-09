import { SetupDriverChoiceData, ListPageItemData, SetupStepLayoutData, ProjectExportAttemptData, ProjectChoiceData, ListPageLayoutData, Icon, RepositoryAccountData } from '../core';
import { AccountListData, SignInReceiptData } from '../accounts';
export type AccountsPage = {
anotherLabel: string,
continueChoice: string,
skipLabel: string,
driverChoices: SetupDriverChoiceData[],
projectNotes: string[],
accountItems: ListPageItemData[],
addForm: AccountListData,
signInReceipt: SignInReceiptData | null,
cursor: SetupCursorData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type ConnectPage = {
cursor: SetupCursorData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type LocalCommandPage = {
instructions: string[],
commandLabel: string,
issueLabel: string,
connectingLine: string,
expiredLine: string,
notes: string[],
awaitedAttempt: ProjectExportAttemptData | null,
cursor: SetupCursorData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type ProjectsConnectedPage = {
anotherChoice: string,
anotherLabel: string,
connectedLabel: string,
projectChoices: ProjectChoiceData[],
cursor: SetupCursorData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type ReadyPage = {
cursor: SetupCursorData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type RepositoryPage = {
cloneLabel: string,
commandChoice: string,
githubAccount: RepositoryAccountData,
cursor: SetupCursorData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type SetupCursorData = {
readonly runId: string,
readonly revision: number,
readonly stepKey: string,
readonly setupTitle: string,
readonly stage: number | null,
readonly stageCount: number,
readonly isLast: boolean,
readonly dismissLabel: string,
};
export type SetupOptionData = {
readonly choice: string,
readonly icon: Icon,
readonly title: string,
readonly line: string,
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
title?: string | null,
};
export type WelcomePage = {
cursor: SetupCursorData,
layout: SetupStepLayoutData,
title?: string | null,
};
