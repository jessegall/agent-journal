import { SetupHeaderData, SetupStepLayoutData, PageActionData, CreationFormData, Icon, ReaderStateData, ReaderFieldData, ReaderSectionData, RecordReaderData, ListResultsData, ListFrameData, ListFiltersData, RecordActionsData, DialogDraftData } from '../core';
export type CreateIntegrationAccountData = {
readonly provider: IntegrationProvider,
readonly token: string | null,
};
export type CreateRepositoryImportData = {
readonly repository: string,
};
export type GithubCommandSetupPage = {
commandLine: string,
showLabel: string,
copyLabel: string,
copiedLabel: string,
waitingLabel: string,
expiresLabel: string,
command: string,
expiresAt: string,
isConnected?: boolean,
nextHref: string,
backHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type GithubConnectingSetupPage = {
failedText: string,
tryAgainLabel: string,
importStatus?: string,
nextHref: string,
retryHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type GithubIdentity = {
readonly remoteId: string,
readonly login: string,
};
export type GithubRepositoriesSetupPage = {
searchLabel: string,
loadingText: string,
noMatchText: string,
tryAgainLabel: string,
listing?: {
repositories: GithubRepositoryData[],
failure: string | null,
},
importHref: string,
backHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type GithubRepositoryData = {
readonly fullName: string,
readonly line: string,
};
export type GithubSetupPage = {
skipLabel: string,
commandHref: string,
tokenHref: string,
backHref: string,
skipHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type GithubTokenSetupPage = {
tokenLabel: string,
tokenHint: string,
connectingLabel: string,
connectHref: string,
backHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type IntegrationAccountActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
};
export type IntegrationAccountListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly hasActions: boolean,
readonly actions: PageActionData[],
};
export type IntegrationAccountReaderData = {
readonly title: string,
readonly meta?: string,
readonly subtitle?: string,
readonly state?: ReaderStateData,
readonly primaryActions: PageActionData[],
readonly secondaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly fields: ReaderFieldData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly sections: ReaderSectionData[],
};
export type IntegrationAccountResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly provider: IntegrationProvider,
readonly status: IntegrationAccountStatus,
readonly login: string | null,
readonly remoteId: string | null,
readonly connectCommand: string | null,
};
export type IntegrationAccountStatus = 'waiting' | 'connected';
export type IntegrationProvider = 'github';
export type IntegrationShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type IntegrationsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type IntegrationsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type RepositoryImportResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly accountId: string,
readonly repository: string,
readonly folder: string,
readonly status: RepositoryImportStatus,
readonly projectId: string | null,
};
export type RepositoryImportStatus = 'waiting' | 'cloned' | 'failed';
export type SealedGithubToken = {
readonly identity: GithubIdentity,
readonly reference: string,
};
export type SetupGithubData = {
readonly accountId: string,
readonly importId: string | null,
};
export type UpdateIntegrationAccountData = {
readonly code: string,
readonly token: string,
};
export type UpdateRepositoryImportData = {
readonly status: RepositoryImportStatus,
};
