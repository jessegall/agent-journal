import { PageComponentData, StepProgressData, DialogChoiceData, SetupStepLayoutData, PageActionData, NextStepData, SetupHeaderData, BreadcrumbData, Icon, CreationFormData, IconStatus, MenuReferenceData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, RecordReaderData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, ReaderLineData } from '../core';
export type AccountTokenDialog = {
tokenForm?: IntegrationTokenFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type AddIntegrationDialog = {
choice?: DialogChoiceData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type CloneAttempt = {
readonly containerName: string,
readonly repository: string,
readonly branch: string,
readonly commit: string,
readonly volume: string,
readonly cloneToken: string,
};
export type CloneProgressData = {
continueLabel: string,
failedText: string,
tryAgainLabel: string,
};
export type CreateIntegrationAccountData = {
readonly provider: string,
readonly token: string | null,
readonly approval?: string,
};
export type CreateRepositoryImportData = {
readonly repository: string,
readonly commit: string | null,
};
export type CreateRepositoryPublicationData = {
readonly name: string,
readonly visibility: RepositoryVisibility,
};
export type GitService = 'git-upload-pack' | 'git-receive-pack';
export type GithubAccountsDialog = {
layout?: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubCommandData = {
continueLabel: string,
commandLine: string,
copyLabel: string,
copiedLabel: string,
waitingLabel: string,
expiresLabel: string,
endedTitle: string,
endedText: string,
readonly command: string | null,
readonly expiresAt: string,
readonly renewal: PageActionData,
};
export type GithubCommandDialog = {
githubCommand?: GithubCommandData,
isConnected?: boolean,
nextStep: NextStepData,
layout?: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubCommandSetupPage = {
githubCommand?: GithubCommandData,
isConnected?: boolean,
nextStep?: NextStepData,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GithubConnectingDialog = {
progress?: CloneProgressData,
importStatus?: string,
importSteps?: StepLineData[],
nextStep: NextStepData,
retryStep: NextStepData,
layout?: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubConnectingSetupPage = {
progress?: CloneProgressData,
importStatus?: string,
importSteps?: StepLineData[],
nextStep?: NextStepData,
retryStep?: NextStepData,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GithubProjectDialog = {
commandHref: string,
commandStep: NextStepData,
tokenStep: NextStepData,
layout?: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubRepositoriesDialog = {
picker?: RepositoryPickerData,
listing?: {
repositories: GithubRepositoryData[],
failure: string | null,
},
previewStep: NextStepData,
layout?: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubRepositoriesSetupPage = {
picker?: RepositoryPickerData,
listing?: {
repositories: GithubRepositoryData[],
failure: string | null,
},
previewStep?: NextStepData,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GithubRepositoryData = {
readonly fullName: string,
readonly line: string,
readonly icon: Icon,
};
export type GithubRepositoryPreviewDialog = {
preview?: RepositoryPreviewData,
confirmHref: string,
connectingStep: NextStepData,
layout?: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubRepositoryPreviewSetupPage = {
preview?: RepositoryPreviewData,
confirmHref: string,
connectingStep?: NextStepData,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GithubSetupPage = {
commandHref: string,
commandStep?: NextStepData,
tokenStep?: NextStepData,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GithubStepDialog = {
layout?: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubTokenData = {
tokenLabel: string,
tokenHint: string,
connectingLabel: string,
};
export type GithubTokenDialog = {
token?: GithubTokenData,
connectHref: string,
repositoriesStep: NextStepData,
layout?: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubTokenSetupPage = {
token?: GithubTokenData,
connectHref: string,
repositoriesStep?: NextStepData,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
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
readonly icon: Icon,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
};
export type IntegrationAccountReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly textBlocks: TextBlockData[],
readonly sections: ReaderSectionData[],
readonly factSections: ReaderSectionData[],
readonly notices: ReaderNoticeData[],
readonly outline?: ReaderOutlineData,
readonly emptyText?: string,
readonly foldedFacts?: string,
readonly iconStatus?: IconStatus,
};
export type IntegrationAccountRequest = {
readonly id: string,
readonly service: string,
readonly href: string,
readonly recipient: string,
readonly note: string,
};
export type IntegrationAccountResource = {
readonly id: string,
readonly actorId: string,
readonly remoteId: string | null,
readonly ownerActorId: string,
readonly number: number,
readonly provider: string,
readonly status: IntegrationAccountStatus,
readonly codeDigest: string | null,
readonly codeExpiresAt: string,
readonly login: string | null,
readonly secretReference: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly connectionHash: string | null,
readonly readsHash: string | null,
readonly connectCommand: string | null,
readonly recipientName: string,
readonly serviceName: string,
readonly imports: RepositoryImportResource[],
readonly newestImports: RepositoryImportResource[],
readonly waitingImports: RepositoryImportResource[],
};
export type IntegrationAccountStatus = 'waiting' | 'connected';
export type IntegrationConnect = 'github_project' | 'token';
export type IntegrationFormat = 'bearer_get' | 'key_graphql';
export type IntegrationIdentity = {
readonly remoteId: string,
readonly login: string,
};
export type IntegrationItem = {
readonly title: string,
readonly detail: string,
};
export type IntegrationListPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationListType = 'issues' | 'repositories' | 'items';
export type IntegrationManifestData = {
readonly version: number,
readonly key: string,
readonly name: string,
readonly host: string,
readonly signIn: IntegrationSignInData,
readonly tools: IntegrationToolData[],
readonly pages: IntegrationPagesData,
};
export type IntegrationOffer = {
readonly provider: string,
readonly name: string,
readonly state: string,
readonly account?: string,
readonly accountHref?: string,
readonly reads: string[],
};
export type IntegrationPagesData = {
readonly connect: IntegrationConnect,
readonly lists: string[],
};
export type IntegrationReadAccess = {
readonly service: IntegrationManifestData,
readonly tokenReference: string,
readonly tokenOwner: string,
};
export type IntegrationReadiness = 'waiting' | 'changed' | 'connected' | 'approval_needed' | 'ready';
export type IntegrationShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationSignInData = {
readonly format: IntegrationFormat,
readonly identity: string,
readonly subject: string,
readonly login: string,
readonly cli: boolean,
};
export type IntegrationTokenFormData = {
readonly line: string,
readonly reads: ReaderLineData[],
readonly note: string,
readonly tokenLabel: string,
readonly tokenHint: string,
readonly submit: string,
readonly cancel: string,
readonly storeHref: string,
};
export type IntegrationToolData = {
readonly key: string,
readonly type: IntegrationListType,
readonly purpose: string,
readonly source: string,
readonly title: string,
readonly detail: string,
};
export type IntegrationsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ManifestDiagnostic = {
readonly file: string,
readonly field: string,
readonly problem: ManifestProblem,
};
export type ManifestProblem = 'folder_unreadable' | 'not_regular_file' | 'file_name' | 'too_large' | 'too_many' | 'syntax' | 'escaped_name' | 'repeated_name' | 'unknown_name' | 'missing_name' | 'wrong_type' | 'invalid_value' | 'github_sign_in' | 'unreadable';
export type ManifestReading = {
readonly services: Record<string, IntegrationManifestData>,
readonly diagnostics: ManifestDiagnostic[],
};
export type PushAttempt = {
readonly containerName: string,
readonly repository: string,
readonly volume: string,
readonly loginToken: string,
};
export type ReadApprovalDialog = {
tokenForm?: IntegrationTokenFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type RenewIntegrationAccountData = {
readonly token: string,
readonly approval: string,
readonly previous: string,
};
export type RepositoryImportResource = {
readonly id: string,
readonly actorId: string,
readonly accountId: string,
readonly projectId: string | null,
readonly fillOperationId: string | null,
readonly number: number,
readonly repository: string,
readonly status: RepositoryImportStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly branch: string,
readonly commit: string,
readonly attempt: number,
readonly tokenDigest: string | null,
readonly note: string | null,
readonly account: IntegrationAccountResource | null,
};
export type RepositoryImportStatus = 'waiting' | 'cloned' | 'failed';
export type RepositoryPickerData = {
searchLabel: string,
loadingText: string,
noMatchText: string,
tryAgainLabel: string,
};
export type RepositoryPreviewData = {
readonly repository: string,
readonly branch: string,
readonly commit: string,
};
export type RepositoryPublicationResource = {
readonly id: string,
readonly actorId: string,
readonly accountId: string,
readonly projectId: string,
readonly name: string,
readonly visibility: RepositoryVisibility,
readonly status: RepositoryPublicationStatus,
readonly repository: string | null,
readonly note: string | null,
readonly attempt: number,
readonly tokenDigest: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly account: IntegrationAccountResource | null,
};
export type RepositoryPublicationStatus = 'creating' | 'pushing' | 'published' | 'failed';
export type RepositoryVisibility = 'private' | 'public';
export type SealedIntegrationToken = {
readonly identity: IntegrationIdentity,
readonly reference: string,
};
export type ServiceRequest = {
readonly path: string,
readonly byteLimit: number,
readonly query: Record<string, number | string>,
};
export type ServiceTokenDialog = {
tokenForm?: IntegrationTokenFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type SetupGithubData = {
readonly accountId: string,
readonly importId: string | null,
};
export type StartCloneAttemptData = {
readonly tokenDigest: string,
};
export type StartPushAttemptData = {
readonly tokenDigest: string,
};
export type StepLineData = {
readonly label: string,
readonly status: StepStatus,
};
export type StepStatus = 'waiting' | 'current' | 'done' | 'failed';
export type UpdateIntegrationAccountData = {
readonly code: string,
readonly token: string,
readonly approval?: string,
};
export type UpdateRepositoryImportData = {
readonly status: RepositoryImportStatus,
readonly note: string | null,
};
export type UpdateRepositoryPublicationData = {
readonly status: RepositoryPublicationStatus,
readonly repository?: string,
readonly note: string | null,
};
