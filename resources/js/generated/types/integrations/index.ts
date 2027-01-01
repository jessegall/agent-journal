import { PageActionData, ReaderChoiceData, MenuItemData, Icon, DialogChoiceData, PageComponentData, StepProgressData, SignInFormData, SetupStepLayoutData, NextStepData, SetupHeaderData, BreadcrumbData, RepositoryAddress, CreationFormData, IconStatus, MenuReferenceData, DriverMarkData, ListFactsData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, MenuData, ReaderFieldData, ReaderSettingData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderStateData, BadgeData, ListPagePagerData, PageLinkData, CodeBlockData, RecordReaderData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, SavedKeyLinkData, ReaderLineData, DialogReferenceData, SignInFieldData } from '../core';
import { RecordCardStatus, RecordCardValueData, ChatPanelData } from '../chat';
export type AccountActionData = {
readonly label: string,
readonly action: string | null,
};
export type AccountChatLineData = {
readonly key: string,
readonly name: string,
readonly line: string | null,
readonly access: string,
readonly href: string | null,
readonly limit: PageActionData | null,
};
export type AccountChatsData = {
readonly newChats: string,
readonly choices: ReaderChoiceData[],
readonly lines: AccountChatLineData[],
readonly count: number,
readonly requests: AccountRequestLineData[],
readonly grants: AccountGrantLineData[],
readonly updates: AccountUpdatesData | null,
readonly notice: string | null,
};
export type AccountGrantLineData = {
readonly key: string,
readonly name: string,
readonly line: string,
readonly stop: PageActionData,
};
export type AccountListing = {
readonly account: undefined,
readonly items: MenuItemData[],
readonly isPending: boolean,
};
export type AccountRepositoryData = {
readonly fullName: string,
readonly line: string,
readonly icon: Icon,
readonly isReadOnly: boolean,
};
export type AccountRequestLineData = {
readonly key: string,
readonly line: string,
readonly repository: RequestedRepositoryLineData,
};
export type AccountSkillData = {
readonly id: string,
readonly name: string,
readonly href: string,
readonly saveHref: string,
readonly triggerVersion: number,
readonly triggers: Record<string, unknown>[],
readonly pairings: AccountSkillRowData[],
};
export type AccountSkillRowData = {
readonly position: number,
readonly action: string,
};
export type AccountSkillsData = {
readonly account: string,
readonly skills: AccountSkillData[],
readonly actions: AccountActionData[],
};
export type AccountUpdatesData = {
readonly isRequested: boolean,
readonly isOn: boolean,
readonly word: string,
readonly choices: PageActionData[],
readonly turn: PageActionData,
};
export type ActionCallResult = {
readonly output: ActionOutputData | null,
readonly change: IntegrationChangeResource | null,
readonly refusal: undefined | null,
};
export type ActionChange = 'changed' | 'new' | 'removed' | 'unchanged';
export type ActionChoiceData = {
readonly isAll: boolean,
readonly except: string[],
};
export type ActionDifference = {
readonly change: ActionChange,
readonly action: IntegrationActionData,
readonly previous: IntegrationActionData | null,
};
export type ActionFieldData = {
readonly name: string,
readonly position: ActionPosition,
readonly sentName: string,
readonly isRequired: boolean,
readonly schema: Record<string, any>,
};
export type ActionFieldLineData = {
readonly name: string,
readonly type: string,
};
export type ActionInput = {
readonly fields: ActionFieldData[],
readonly format: BodyFormat,
};
export type ActionMethod = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE' | 'TOOL';
export type ActionOutputData = {
readonly text: string,
readonly isFailure: boolean,
readonly isCut: boolean,
};
export type ActionPosition = 'path' | 'query' | 'header' | 'body' | 'whole_body';
export type ActionReference = {
readonly accountId: string,
readonly version: number,
readonly key: string,
};
export type AddChatRepositoryData = {
readonly inboxId: string,
readonly repository: string,
readonly isWholeOwner: boolean,
};
export type AddIntegrationDialog = {
choice: DialogChoiceData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type AgentServiceLimitResource = {
readonly id: string,
readonly actorId: string,
readonly parentActorId: string | null,
readonly isLimited: boolean,
readonly accesses: Record<string, string>,
readonly createdAt: string,
readonly updatedAt: string,
};
export type AnswerRepositoryRequestData = {
readonly answer: RepositoryAnswer,
readonly repository: string,
};
export type BeforeIntegrationConditionData = {
readonly account: string,
readonly action: string | null,
readonly key: string,
};
export type BodyFormat = 'none' | 'json' | 'form';
export type CallFilter = 'all' | 'done' | 'refused' | 'denied' | 'no_answer';
export type CallIntegrationActionData = {
readonly action: string,
readonly arguments: Record<string | number, any>,
};
export type CallOutcome = 'done' | 'refused' | 'denied' | 'no_answer';
export type ChangeNoticeData = {
readonly text: string,
readonly time: string | null,
readonly next: PageActionData | null,
};
export type ChangeReviewDialog = {
changeForm: ChangeReviewFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ChangeReviewFormData = {
readonly name: ReplacedTextData,
readonly address: ReplacedTextData,
readonly changes: ChangedActionData[],
readonly unchanged: ChangedActionData[],
readonly unchangedLabel: string,
readonly endsAllowAll: boolean,
readonly notice: ChangeNoticeData | null,
readonly canApprove: boolean,
readonly approveHref: string,
readonly refuseHref: string,
};
export type ChangedActionData = {
readonly key: string,
readonly label: string,
readonly request: string,
readonly runs: string | null,
readonly change: string | null,
readonly isRemoved: boolean,
readonly isOpen: boolean,
readonly lines: ChangedLineData[],
};
export type ChangedLineData = {
readonly text: string,
readonly change: LineChange,
readonly name: string | null,
};
export type ChatAccountAccess = 'off' | 'chosen' | 'all' | 'needs_approval' | 'at_once';
export type ChatAccountResource = {
readonly id: string,
readonly inboxId: string,
readonly accountId: string,
readonly access: ChatAccountAccess,
readonly createdAt: string,
readonly updatedAt: string,
readonly isChosen: boolean,
readonly account: IntegrationAccountResource | null,
};
export type ChatIntegrationData = {
readonly key: string,
readonly icon: Icon,
readonly name: string,
readonly line: string,
readonly needsViewer: boolean,
readonly isOff: boolean,
readonly access: string,
readonly choices: ReaderChoiceData[],
readonly action: PageActionData | null,
readonly image: string | null,
};
export type ChatIntegrationsData = {
readonly accounts: ChatIntegrationData[],
readonly hasRepositories: boolean,
readonly repositories: ChatRepositoryLineData[],
readonly emptyNote: string | null,
readonly canAdd: boolean,
readonly isOnMachine: boolean,
readonly manageHref: string,
};
export type ChatProjectResource = {
readonly id: string,
readonly inboxId: string,
readonly projectId: string,
readonly actorId: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ChatRepositoryLineData = {
readonly key: string,
readonly owner: string | null,
readonly name: string,
readonly line: string | null,
readonly note: string | null,
readonly remove: PageActionData | null,
readonly undo: PageActionData | null,
readonly ask: PageActionData | null,
};
export type ChatRepositoryPickerData = {
readonly groups: RepositoryGroupData[],
readonly isCutOff: boolean,
readonly failure: string | null,
readonly notReached: string | null,
readonly isPending: boolean,
readonly address: string | null,
};
export type ChatRepositoryResource = {
readonly id: string,
readonly inboxId: string,
readonly projectId: string | null,
readonly actorId: string,
readonly removedByActorId: string | null,
readonly host: string,
readonly owner: string,
readonly name: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly removedAt: string | null,
};
export type CheckRefusal = 'unreadable' | 'branch_gone' | 'token_refused' | 'account_unusable' | 'unreachable';
export type CloneAttempt = {
readonly containerName: string,
readonly repository: string,
readonly branch: string,
readonly commit: string | null,
readonly volume: string,
readonly cloneToken: string,
};
export type ConnectGitDialog = {
signInForm: SignInFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ConnectedServiceRecord = {
readonly id: string,
readonly ownerActorId: string,
readonly name: string,
readonly isReadOnly: boolean,
readonly accesses: ChatAccountAccess[],
};
export type CreateIntegrationAccountData = {
readonly provider: string,
readonly token: string | null,
readonly approval?: string,
readonly name: string | null,
};
export type CreateIntegrationCallData = {
readonly actorId: string,
readonly action: string,
readonly outcome: CallOutcome,
readonly inboxId: string | null,
readonly isSignInRefused: boolean,
};
export type CreateIntegrationChangeData = {
readonly title: string,
readonly action: string,
readonly request: PreparedRequestData,
readonly inboxId: string | null,
};
export type CreateIntegrationProposalData = {
readonly reason: string,
readonly openapi: string | null,
readonly integration: string | null,
readonly name: string | null,
readonly address: string | null,
readonly openapiUrl: string | null,
readonly mcpUrl: string | null,
readonly actions: string[],
readonly removeActions: string[],
};
export type CreateRepositoryImportData = {
readonly repository: string,
readonly commit: string | null,
readonly branch: string | null,
};
export type CreateRepositoryPublicationData = {
readonly name: string,
readonly visibility: RepositoryVisibility,
readonly group: string | null,
};
export type DecidedRepositoryData = {
readonly repository: string,
readonly decision: string,
};
export type DescribedServiceData = {
readonly accountId: string,
readonly name: string,
readonly definition: IntegrationDefinitionData,
readonly signIn: SavedSignInData | null,
readonly version: number,
readonly inboxId: string | null,
readonly proposerActorId: string | null,
readonly restoredNumber: number | null,
};
export type DescribedServiceResource = {
readonly id: string,
readonly accountId: string,
readonly inboxId: string | null,
readonly version: number,
readonly definition: IntegrationDefinitionData,
readonly createdAt: string,
readonly updatedAt: string,
readonly account: IntegrationAccountResource | null,
readonly proposals: IntegrationProposalResource[],
readonly versions: IntegrationVersionResource[],
};
export type FinishIntegrationChangeData = {
readonly outcome: IntegrationChangeStatus,
readonly output: string,
readonly call: CallOutcome | null,
readonly isSignInRefused: boolean,
};
export type FoundIcon = {
readonly host: string,
readonly type: ImageType,
readonly content: string,
};
export type GitAccountChoice = {
readonly accounts: undefined[],
readonly refusal: undefined | null,
readonly closedInboxIds: string[],
readonly ofProject: undefined | null,
};
export type GitLogin = {
readonly username: string,
readonly password: string,
};
export type GitServerDialog = {
signInForm: SignInFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GitServerReply = 'open' | 'login_refused' | 'not_found';
export type GitService = 'git-upload-pack' | 'git-receive-pack';
export type GithubAccountsDialog = {
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubCommandData = {
continueLabel: string,
commandLine: string,
waitingLabel: string,
expiresLabel: string,
endedTitle: string,
endedText: string,
readonly command: string | null,
readonly expiresAt: string,
readonly renewal: PageActionData,
};
export type GithubCommandDialog = {
githubCommand: GithubCommandData,
isConnected: boolean,
nextStep: NextStepData,
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubCommandSetupPage = {
githubCommand: GithubCommandData,
isConnected: boolean,
nextStep: NextStepData,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GithubJson = {
readonly value: any,
};
export type GithubPath = {
readonly names: string[],
};
export type GithubProjectDialog = {
commandHref: string,
commandStep: NextStepData,
tokenStep: NextStepData,
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubRepositoriesDialog = {
picker: RepositoryPickerData,
listing?: RepositoryListingData,
picking: RepositoryPickData,
check: RepositoryCheckData,
asked: string,
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubRepositoriesSetupPage = {
picker: RepositoryPickerData,
listing?: RepositoryListingData,
picking: RepositoryPickData,
check: RepositoryCheckData,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GithubRestForm = 'file' | 'raw' | 'diff';
export type GithubRestRequest = {
readonly route: GithubRestRoute,
readonly method: string,
readonly address: string,
readonly path: RepositoryPath | null,
readonly accept: string,
readonly values: Record<string, unknown>,
readonly file: SentFile | null,
};
export type GithubRestRoute = {
readonly gives: string,
readonly takes: string[],
readonly form: GithubRestForm | null,
};
export type GithubSetupPage = {
commandHref: string,
commandStep: NextStepData,
tokenStep: NextStepData,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GithubStepDialog = {
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubTokenData = {
nameLabel: string,
nameHint: string,
tokenLabel: string,
tokenHint: string,
limitHref: string,
limitLabel: string,
limitHint: string,
connectingLabel: string,
};
export type GithubTokenDialog = {
token: GithubTokenData,
connectHref: string,
repositoriesStep: NextStepData,
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GithubTokenSetupPage = {
token: GithubTokenData,
connectHref: string,
repositoriesStep: NextStepData,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type GitlabDialog = {
signInForm: SignInFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type GivenClientData = {
readonly name: string,
readonly secret: string | null,
readonly scopes: string | null,
};
export type GivenClientFormData = {
readonly clientLabel: string,
readonly secretLabel: string,
readonly scopesLabel: string,
readonly scopesHint: string,
readonly returnLabel: string,
readonly returnAddress: string,
};
export type GraphqlOperation = {
readonly isChange: boolean,
readonly selections: GraphqlSelection[],
};
export type GraphqlReach = {
readonly repositories: RepositoryAddress[],
readonly recordIds: string[],
readonly userIds: string[],
readonly branchOwners: string[],
readonly rewrites: string[],
readonly headIds: string[],
};
export type GraphqlSelection = {
readonly name: string,
readonly onType: string | null,
readonly arguments: Record<string, any>,
readonly selections: GraphqlSelection[],
readonly position: number,
readonly opening: number,
readonly isRenamed: boolean,
readonly shownAs: string,
};
export type GraphqlType = {
readonly values: string[],
readonly links: Record<string, string>,
readonly narrowed: Record<string, string>,
readonly replaced: Record<string, string>,
};
export type ImageType = 'image/png' | 'image/x-icon' | 'image/jpeg' | 'image/gif' | 'image/webp';
export type ImportCheck = 'checking' | 'passed' | 'refused';
export type ImportCommitData = {
readonly commit: string,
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
readonly icon: Icon | `${string}:${string}`,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type IntegrationAccountPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationAccountReaderData = {
readonly title: string,
readonly icon?: Icon | `${string}:${string}`,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly pills: ReaderPillData[],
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
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly image: string | null,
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
readonly serviceIconId: string | null,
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
readonly name: string | null,
readonly signInRefusedAt: string | null,
readonly keyToken: string | null,
readonly newChats: ChatAccountAccess,
readonly server: string | null,
readonly updateUse: UpdateUse,
readonly keyEndsOn: string | null,
readonly keyEndNotedFor: string | null,
readonly keyScope: KeyScope | null,
readonly iconSoughtAt: string | null,
readonly renewingReference: string | null,
readonly renewingUntil: string | null,
readonly connectCommand: string | null,
readonly recipientName: string,
readonly serviceName: string,
readonly describedService: DescribedServiceResource | null,
readonly imports: RepositoryImportResource[],
readonly newestImports: RepositoryImportResource[],
readonly serviceIcon: ServiceIconResource | null,
};
export type IntegrationAccountStatus = 'waiting' | 'connected';
export type IntegrationActionData = {
readonly key: string,
readonly label: string,
readonly method: ActionMethod,
readonly target: string,
readonly format: BodyFormat,
readonly isRead: boolean,
readonly fields: ActionFieldData[],
readonly signIn: SignInCredentialData[],
readonly version: number,
readonly description: string | null,
};
export type IntegrationActionLineData = {
readonly key: string,
readonly label: string,
readonly request: string,
readonly permission: string,
};
export type IntegrationCallLineData = {
readonly id: string,
readonly action: string,
readonly caller: string,
readonly outcome: CallOutcome,
readonly outcomeLabel: string,
readonly at: string,
};
export type IntegrationCallListData = {
readonly backHref: string,
readonly backLabel: string,
readonly calls: IntegrationCallLineData[],
readonly filters: ListFiltersData,
readonly pager: ListPagePagerData,
};
export type IntegrationCallResource = {
readonly id: string,
readonly accountId: string,
readonly actorId: string,
readonly inboxId: string | null,
readonly action: string,
readonly outcome: CallOutcome,
readonly createdAt: string,
readonly account: IntegrationAccountResource | null,
};
export type IntegrationCallsPage = {
callList: IntegrationCallListData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationChangeActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type IntegrationChangeCardData = {
readonly decision: IntegrationChangeDecisionData,
readonly label: string,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
readonly isActionForWriters: boolean,
readonly author?: PageLinkData,
};
export type IntegrationChangeDecisionData = {
readonly request: CodeBlockData,
readonly output: CodeBlockData | null,
readonly outputLabel: string,
readonly allow: PageActionData | null,
readonly refuse: PageActionData | null,
readonly askedLine: string,
};
export type IntegrationChangePage = {
reader: RecordReaderData,
decision: IntegrationChangeDecisionData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationChangeReaderData = {
readonly title: string,
readonly icon?: Icon | `${string}:${string}`,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly pills: ReaderPillData[],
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
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly image: string | null,
};
export type IntegrationChangeResource = {
readonly id: string,
readonly accountId: string,
readonly actorId: string,
readonly inboxId: string | null,
readonly title: string,
readonly action: string,
readonly request: PreparedRequestData,
readonly status: IntegrationChangeStatus,
readonly output: string | null,
readonly expiresAt: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly reason: string | null,
readonly account: IntegrationAccountResource | null,
};
export type IntegrationChangeStatus = 'waiting' | 'sending' | 'sent' | 'not_sent' | 'refused' | 'expired' | 'unknown';
export type IntegrationDefinitionData = {
readonly source: IntegrationSource,
readonly destination: string,
readonly actions: IntegrationActionData[],
readonly signIn: SignInCredentialData[],
};
export type IntegrationIdentity = {
readonly remoteId: string,
readonly login: string,
};
export type IntegrationItem = {
readonly title: string,
readonly detail: string,
};
export type IntegrationListPage = {
reader: RecordReaderData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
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
readonly state: IntegrationReadiness,
readonly account?: string,
readonly accountHref?: string,
readonly reads: string[],
};
export type IntegrationOverviewData = {
readonly state: string,
readonly refusal: string | null,
readonly refusedAt: string | null,
readonly address: string,
readonly signIn: string,
readonly signInKey: SavedKeyLinkData | null,
readonly actions: IntegrationActionLineData[],
readonly versions: IntegrationVersionLineData[],
readonly versionCount: number,
readonly calls: IntegrationCallLineData[],
readonly callCount: number,
readonly callsHref: string,
};
export type IntegrationPagesData = {
readonly connect: string,
readonly lists: string[],
};
export type IntegrationProposalActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type IntegrationProposalCardData = {
readonly decision: IntegrationProposalDecisionData,
readonly label: string,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
readonly isActionForWriters: boolean,
readonly author?: PageLinkData,
};
export type IntegrationProposalDecisionData = {
readonly address: string,
readonly reason: string,
readonly facts: string,
readonly review: PageActionData | null,
readonly refuse: PageActionData | null,
};
export type IntegrationProposalPage = {
reader: RecordReaderData,
decision: IntegrationProposalDecisionData,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationProposalReaderData = {
readonly title: string,
readonly icon?: Icon | `${string}:${string}`,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly pills: ReaderPillData[],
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
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly image: string | null,
};
export type IntegrationProposalResource = {
readonly id: string,
readonly actorId: string,
readonly deciderActorId: string,
readonly inboxId: string,
readonly serviceId: string | null,
readonly baseVersion: number | null,
readonly name: string,
readonly reason: string,
readonly reading: ServiceReadingData,
readonly status: IntegrationProposalStatus,
readonly expiresAt: string,
readonly decidedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly service: DescribedServiceResource | null,
};
export type IntegrationProposalStatus = 'waiting' | 'approved' | 'denied' | 'expired' | 'replaced';
export type IntegrationReach = 'this_chat' | 'all_chats';
export type IntegrationReachOptionData = {
readonly value: IntegrationReach,
readonly label: string,
};
export type IntegrationReadAccess = {
readonly service: IntegrationManifestData,
readonly permit: KeyPermit,
};
export type IntegrationReadiness = 'missing' | 'waiting' | 'changed' | 'connected' | 'approval_needed' | 'ready' | 'sign_in_refused';
export type IntegrationSection = 'built-in' | 'added';
export type IntegrationShowPage = {
reader: RecordReaderData,
overview: IntegrationOverviewData | null,
chats: AccountChatsData | null,
skills: AccountSkillsData | null,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationSignInData = {
readonly format: string,
readonly identity: string,
readonly subject: string,
readonly login: string,
readonly cli: boolean,
};
export type IntegrationSource = 'openapi' | 'mcp';
export type IntegrationTokenFormData = {
readonly line: string,
readonly reads: ReaderLineData[],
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
export type IntegrationVersionLineData = {
readonly number: number,
readonly title: string,
readonly change: string,
readonly credit: string,
readonly at: string,
readonly undo: PageActionData | null,
};
export type IntegrationVersionResource = {
readonly id: string,
readonly approverActorId: string,
readonly proposerActorId: string | null,
readonly serviceId: string,
readonly number: number,
readonly restoredNumber: number | null,
readonly name: string,
readonly definition: IntegrationDefinitionData,
readonly createdAt: string,
readonly root: DescribedServiceResource | null,
};
export type IntegrationsCard = {
integrations: ChatIntegrationsData,
picker?: ChatRepositoryPickerData,
panel: ChatPanelData,
};
export type IntegrationsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type IntegrationsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type KeyDetails = {
readonly endsOn: undefined | null,
readonly scope: KeyScope | null,
};
export type KeyEnd = object;
export type KeyPermit = {
readonly accountId: string,
readonly provider: string,
readonly username: string | null,
readonly reference: string | null,
readonly owner: string,
readonly hosts: string[],
};
export type KeyScope = 'read' | 'push' | 'full' | 'limited';
export type LeftOutAction = {
readonly key: string,
readonly reason: string,
};
export type LentRepository = {
readonly ownerActorId: string,
readonly isOpen: boolean,
readonly isAsked: boolean,
readonly answer: RepositoryAnswer | null,
};
export type LimitChatsData = {
readonly inboxIds: string[],
};
export type LimitChatsDialog = {
limitForm: LimitChatsFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type LimitChatsFormData = {
readonly chats: LimitedChatData[],
readonly storeHref: string,
};
export type LimitedChatData = {
readonly key: string,
readonly name: string,
readonly project: string | null,
};
export type LineChange = 'added' | 'removed' | 'kept';
export type LinkedKeyData = {
readonly credential: string,
readonly token: string,
readonly ownerId: string,
readonly before: string,
};
export type ListedRepositoryData = {
readonly fullName: string,
readonly isPrivate: boolean,
readonly updatedAt: string,
readonly canPush: boolean,
};
export type ListedServicePage = {
reader: RecordReaderData,
service: Record<string, unknown>,
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type MadeProposal = {
readonly proposalId: string,
readonly leftOut: LeftOutAction[],
};
export type NewProposal = {
readonly deciderActorId: string,
readonly inboxId: string,
readonly name: string,
readonly reason: string,
readonly reading: ServiceReadingData,
readonly change: ProposedChange | null,
};
export type OAuthGrantData = {
readonly clientId: string,
readonly authMethod: undefined,
readonly clientSecret: string | null,
readonly refreshToken: string | null,
readonly expiresAt: number | null,
readonly scope: string | null,
};
export type OfferedAction = {
readonly accountId: string,
readonly service: string,
readonly definition: IntegrationDefinitionData,
readonly action: IntegrationActionData,
readonly needsApproval: boolean,
readonly tokenName: string | null,
};
export type OfferedActionData = {
readonly action: string,
readonly service: string,
readonly label: string,
readonly description: string,
readonly needsApproval: boolean,
};
export type PreparedRequestData = {
readonly method: ActionMethod,
readonly target: string,
readonly format: BodyFormat,
readonly query: string[],
readonly headers: Record<string, string>,
readonly body: Record<string | number, any>,
};
export type ProjectGithubAccountResource = {
readonly id: string,
readonly projectId: string,
readonly accountId: string | null,
readonly choiceId: string | null,
readonly choiceAccountId: string | null,
readonly choiceActorId: string | null,
readonly repository: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly host: string,
readonly refusal: CheckRefusal | null,
readonly choiceStartedAt: string | null,
readonly account: IntegrationAccountResource | null,
};
export type ProposalActionData = {
readonly key: string,
readonly request: string,
readonly runs: string,
readonly signsIn: boolean,
};
export type ProposalReadingDialog = {
readingForm: ProposalReadingFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ProposalReadingFormData = {
readonly address: string,
readonly status: string,
readonly readHref: string,
readonly refuseHref: string,
};
export type ProposalReceiptData = {
readonly proposal: string,
readonly state: string,
readonly link: string,
readonly address: string,
readonly signIn?: string,
readonly needsKey?: boolean,
readonly actions?: Record<string, any>[],
readonly leftOut?: LeftOutAction[],
readonly note?: string,
};
export type ProposalReviewDialog = {
proposalForm: ProposalReviewFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ProposalReviewFormData = {
readonly name: string,
readonly address: string,
readonly reaches: IntegrationReachOptionData[],
readonly groups: ProposedActionGroupData[],
readonly approveHref: string,
readonly refuseHref: string,
};
export type ProposedActionData = {
readonly key: string,
readonly label: string,
readonly request: string,
readonly description: string | null,
readonly fields: ActionFieldLineData[],
readonly reason: string | null,
};
export type ProposedActionGroupData = {
readonly title: string,
readonly actions: ProposedActionData[],
};
export type ProposedChange = {
readonly serviceId: string,
readonly baseVersion: number,
};
export type ProposedService = {
readonly reading: ServiceReadingData,
readonly leftOut: LeftOutAction[],
};
export type ProviderIconPropsData = {
providerIcons: Record<string, string>,
};
export type ProviderRead = 'listing' | 'rights';
export type PushAttempt = {
readonly containerName: string,
readonly host: string,
readonly repository: string,
readonly volume: string,
readonly loginToken: string,
};
export type ReadActionData = {
readonly key: string,
readonly label: string,
readonly detail: string,
readonly action: IntegrationActionData | null,
readonly signIns: string[],
readonly isPublic: boolean,
readonly reason: string | null,
};
export type ReadApprovalDialog = {
tokenForm: IntegrationTokenFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type RefuseIntegrationChangeData = {
readonly reason: string | null,
};
export type RemoteMessage = {
readonly id: number | string | null,
readonly method: string | null,
};
export type RemoteToolResult = {
readonly text: string,
readonly isFailure: boolean,
};
export type RenameIntegrationAccountData = {
readonly name: string,
};
export type RenewIntegrationAccountData = {
readonly token: string,
readonly approval: string,
readonly previous: string | null,
};
export type RenewRepositoryImportData = {
readonly fillId: string,
};
export type RenewSignInData = {
readonly previousReference: string,
readonly reference: string,
readonly keyToken: string | null,
};
export type ReplacedTextData = {
readonly text: string,
readonly previous: string | null,
};
export type RepositoryAnswer = 'waiting' | 'one_chat' | 'every_chat' | 'denied';
export type RepositoryCheckData = {
readonly nextStep: NextStepData,
readonly status: string,
readonly repository: string,
readonly failure: string,
};
export type RepositoryDecisionData = {
readonly repositories: RequestedRepositoryLineData[],
readonly consequence: string | null,
readonly answersForAll: PageActionData[],
readonly decided: DecidedRepositoryData[],
};
export type RepositoryGrantResource = {
readonly id: string,
readonly accountId: string,
readonly inboxId: string | null,
readonly host: string,
readonly owner: string,
readonly name: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly account: IntegrationAccountResource | null,
};
export type RepositoryGroupData = {
readonly key: string,
readonly name: string | null,
readonly addHref: string,
readonly options: RepositoryOptionData[],
};
export type RepositoryImportResource = {
readonly id: string,
readonly actorId: string,
readonly accountId: string,
readonly projectId: string | null,
readonly fillOperationId: string | null,
readonly number: number,
readonly repository: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly branch: string | null,
readonly commit: string | null,
readonly attempt: number,
readonly tokenDigest: string | null,
readonly checkStatus: ImportCheck,
readonly refusal: CheckRefusal | null,
readonly checkAttempts: number,
readonly account: IntegrationAccountResource | null,
};
export type RepositoryListingData = {
readonly repositories: AccountRepositoryData[],
readonly isPending: boolean,
readonly failure: string | null,
readonly note: string | null,
};
export type RepositoryOptionData = {
readonly repository: string,
readonly label: string,
readonly isWholeOwner: boolean,
readonly line: string | null,
readonly note: string | null,
readonly removeHref: string | null,
readonly isListed: boolean,
};
export type RepositoryPath = {
readonly address: RepositoryAddress,
readonly rest: GithubPath,
};
export type RepositoryPickData = {
readonly href: string,
readonly checkingLabel: string,
readonly tokenLabel: string,
readonly tokenStep: NextStepData,
};
export type RepositoryPickerData = {
searchLabel: string,
loadingText: string,
noMatchText: string,
tryAgainLabel: string,
};
export type RepositoryPreviewData = {
readonly repository: string,
readonly branch: string,
readonly commit: string | null,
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
readonly group: string | null,
readonly account: IntegrationAccountResource | null,
};
export type RepositoryPublicationStatus = 'creating' | 'pushing' | 'published' | 'failed';
export type RepositoryRefusalResource = {
readonly id: string,
readonly accountId: string,
readonly inboxId: string,
readonly repository: string,
readonly createdAt: string,
readonly account: IntegrationAccountResource | null,
};
export type RepositoryRequestCardData = {
readonly decision: RepositoryDecisionData,
readonly label: string,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: MenuReferenceData | null,
readonly value?: RecordCardValueData,
readonly iconStatus: IconStatus | null,
readonly action: PageActionData | null,
readonly standsInChat?: boolean,
readonly isActionForWriters: boolean,
readonly author?: PageLinkData,
};
export type RepositoryRequestResource = {
readonly id: string,
readonly inboxId: string,
readonly accountId: string,
readonly actorId: string,
readonly isForOthers: boolean,
readonly repositories: RequestedRepositoryData[],
readonly endedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly account: IntegrationAccountResource | null,
};
export type RepositoryVisibility = 'private' | 'public';
export type RequestedRepositoryData = {
readonly host: string,
readonly repository: string,
readonly canWrite: boolean,
readonly answer: RepositoryAnswer,
};
export type RequestedRepositoryLineData = {
readonly repository: string,
readonly line: string,
readonly answers: PageActionData[],
};
export type RestoreIntegrationDefinitionData = {
readonly version: number,
};
export type ReviewedActionItemData = {
readonly key: string,
readonly label: string,
readonly line: string,
readonly reason: string | null,
};
export type ReviewedActionListData = {
readonly items: ReviewedActionItemData[],
readonly line: string,
};
export type SavedSignInData = {
readonly values: Record<string, string>,
readonly grant: OAuthGrantData | null,
readonly linkedKeys: LinkedKeyData[],
};
export type SealedGitServer = {
readonly provider: string,
readonly server: string,
readonly username: string,
readonly reference: string,
readonly details: KeyDetails,
};
export type SealedIntegration = {
readonly service: DescribedServiceData,
readonly signInReference: string | null,
readonly keyToken: string | null,
};
export type SealedIntegrationToken = {
readonly identity: IntegrationIdentity,
readonly reference: string,
readonly details: KeyDetails,
};
export type SentFile = {
readonly content: undefined,
readonly type: string,
readonly size: number,
};
export type SentryAddressDialog = {
sourceForm: ServiceSourceFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type SentryDialog = {
choice: DialogChoiceData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type SentryPlace = 'cloud' | 'server';
export type ServiceChoice = {
readonly key: string,
readonly name: string,
readonly icon: Icon,
readonly line: string,
readonly dialog: DialogReferenceData,
};
export type ServiceDifference = {
readonly actions: ActionDifference[],
};
export type ServiceDraftData = {
readonly id: string,
readonly reading: ServiceReadingData,
readonly accountId: string,
readonly isReplacement: boolean,
readonly version: number,
readonly signInKey: string | null,
readonly signIn: SavedSignInData | null,
readonly proposalId: string | null,
readonly restoredNumber: number | null,
readonly isSignInOnly: boolean,
};
export type ServiceDraftDialog = {
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ServiceIconResource = {
readonly id: string,
readonly host: string,
readonly type: ImageType | null,
readonly content: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly soughtAt: undefined | null,
};
export type ServiceReadingData = {
readonly source: IntegrationSource,
readonly name: string,
readonly destination: string,
readonly signIns: SignInChoiceData[],
readonly actions: ReadActionData[],
readonly needsGivenClient: boolean,
};
export type ServiceRequest = {
readonly path: string,
readonly byteLimit: number,
readonly query: Record<string, number | string>,
};
export type ServiceReviewDialog = {
reviewForm: ServiceReviewFormData,
listing?: ReviewedActionListData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ServiceReviewFormData = {
readonly nameLabel: string,
readonly name: string,
readonly addressLabel: string,
readonly address: string,
readonly chosen: ActionChoiceData,
readonly searchLabel: string,
readonly allLabel: string,
readonly noneLabel: string,
readonly note: string,
readonly submit: string,
readonly saveHref: string,
};
export type ServiceServer = {
readonly name: string,
readonly host: string,
};
export type ServiceSignInDialog = {
signInForm: ServiceSignInFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ServiceSignInFormData = {
readonly addressLabel: string,
readonly address: ReplacedTextData | null,
readonly note: string,
readonly wayLabel: string,
readonly ways: SignInWayData[],
readonly storeHref: string,
readonly submit: string,
readonly pageHref: string,
readonly skipLabel: string | null,
readonly cancelLabel: string | null,
readonly refuseHref: string | null,
readonly pageLabel: string | null,
readonly keyPicker: PageComponentData | null,
readonly givenClient: GivenClientFormData | null,
};
export type ServiceSourceDialog = {
sourceForm: ServiceSourceFormData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ServiceSourceFormData = {
readonly line: string,
readonly label: string,
readonly placeholder: string,
readonly takesSpecification: boolean,
readonly fileLabel: string,
readonly addressLabel: string,
readonly addressHint: string,
readonly submit: string,
readonly cancel: string,
readonly readHref: string,
readonly given: string | null,
};
export type SetChatAccountData = {
readonly inboxId: string,
readonly access: ChatAccountAccess,
};
export type SetNewChatAccessData = {
readonly access: ChatAccountAccess,
};
export type SetUpdateUseData = {
readonly use: UpdateUse,
};
export type SetupGithubData = {
readonly accountId: string,
readonly importId: string | null,
};
export type SignInChoiceData = {
readonly key: string,
readonly credentials: SignInCredentialData[],
};
export type SignInCredentialData = {
readonly name: string,
readonly type: SignInType,
readonly field: string | null,
};
export type SignInType = 'bearer' | 'basic' | 'header' | 'query';
export type SignInWayData = {
readonly key: string,
readonly label: string,
readonly fields: SignInFieldData[],
};
export type StartCloneAttemptData = {
readonly tokenDigest: string,
};
export type StartPushAttemptData = {
readonly tokenDigest: string,
};
export type UpdateIntegrationAccountData = {
readonly code: string,
readonly token: string,
readonly approval?: string,
};
export type UpdateRepositoryPublicationData = {
readonly status: RepositoryPublicationStatus,
readonly repository?: string,
readonly note: string | null,
};
export type UpdateUse = 'not_requested' | 'requested' | 'allowed' | 'refused';
export type WaitingChangeData = {
readonly change: string,
readonly state: string,
readonly link: string,
readonly note: string,
};
export type WorkAllowance = {
readonly accountId: string,
readonly version: number,
readonly allowedBy: string,
};
export const addChatRepositoryLimits = {
    "repository": 300
}
export const beforeIntegrationConditionLimits = {
    "action": 160,
    "key": 80
}
export const createIntegrationAccountLimits = {
    "approval": 64,
    "name": 60
}
export const createIntegrationProposalLimits = {
    "reason": 300,
    "integration": 26,
    "name": 80,
    "address": 500,
    "openapiUrl": 500,
    "mcpUrl": 500
}
export const createRepositoryImportLimits = {
    "repository": 200,
    "branch": 255
}
export const createRepositoryPublicationLimits = {
    "name": 100,
    "group": 255
}
export const describedServiceLimits = {
    "name": 80
}
export const refuseIntegrationChangeLimits = {
    "reason": 2000
}
export const renameIntegrationAccountLimits = {
    "name": 60
}
export const renewIntegrationAccountLimits = {
    "token": 255,
    "approval": 64,
    "previous": 64
}
export const updateIntegrationAccountLimits = {
    "code": 100,
    "token": 255,
    "approval": 64
}
export const updateRepositoryPublicationLimits = {
    "repository": 200,
    "note": 1000
}
