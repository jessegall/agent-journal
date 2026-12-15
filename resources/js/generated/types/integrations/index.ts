import { SetupHeaderData, SetupStepLayoutData, PageActionData, CreationFormData, Icon, ReaderStateData, MenuData, ReaderFieldData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, RecordReaderData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
export type CloneAttempt = {
readonly containerName: string,
readonly repository: string,
readonly branch: string,
readonly commit: string,
readonly volume: string,
readonly cloneToken: string,
};
export type CreateIntegrationAccountData = {
readonly provider: IntegrationProvider,
readonly token: string | null,
};
export type CreateRepositoryImportData = {
readonly repository: string,
readonly branch: string,
readonly commit: string,
};
export type GithubCommandSetupPage = {
continueLabel: string,
commandLine: string,
copyLabel: string,
copiedLabel: string,
waitingLabel: string,
expiresLabel: string,
command: string,
expiresAt: string,
isConnected?: boolean,
nextHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type GithubConnectingSetupPage = {
continueLabel: string,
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
previewHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type GithubRepositoryData = {
readonly fullName: string,
readonly line: string,
};
export type GithubRepositoryPreviewSetupPage = {
preview?: RepositoryPreviewData,
confirmHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type GithubSetupPage = {
commandHref: string,
tokenHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type GithubTokenSetupPage = {
tokenLabel: string,
tokenHint: string,
connectingLabel: string,
connectHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type IntegrationAccountActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type IntegrationAccountListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly contextMenu: string | null,
readonly actions: PageActionData[],
};
export type IntegrationAccountReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly state?: ReaderStateData,
readonly facts: string[],
readonly contextMenu: string | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly textBlocks: TextBlockData[],
readonly sections: ReaderSectionData[],
readonly factSections: ReaderSectionData[],
readonly notices: ReaderNoticeData[],
readonly outline?: ReaderOutlineData,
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
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type IntegrationsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type IntegrationsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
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
readonly branch: string,
readonly commit: string,
readonly attempt: number,
readonly projectId: string | null,
};
export type RepositoryImportStatus = 'waiting' | 'cloned' | 'failed';
export type RepositoryPreviewData = {
readonly repository: string,
readonly branch: string,
readonly commit: string,
};
export type SealedGithubToken = {
readonly identity: GithubIdentity,
readonly reference: string,
};
export type SetupGithubData = {
readonly accountId: string,
readonly importId: string | null,
};
export type StartCloneAttemptData = {
readonly tokenDigest: string,
};
export type UpdateIntegrationAccountData = {
readonly code: string,
readonly token: string,
};
export type UpdateRepositoryImportData = {
readonly status: RepositoryImportStatus,
readonly note: string,
};
