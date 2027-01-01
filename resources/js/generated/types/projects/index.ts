import { DialogChoiceData, PageComponentData, StepProgressData, SetupStepLayoutData, ReaderLineData, NextStepData, SetupHeaderData, BreadcrumbData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, PageActionData, ListDetailData, Icon, IconStatus, MenuReferenceData, DriverMarkData, ListFactsData, Mount, VolumeInspectionData, CreationFormData, ReaderStateData, PageLinkData, DeletionData, StateTone, ReaderFieldData, UsageData, BadgeData, RecordReaderData, ReaderSettingData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData } from '../core';
import { RecordCardStatus, RecordCardValueData } from '../chat';
export type AddProjectDialog = {
choice: DialogChoiceData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type AddProjectStepDialog = {
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type AgentProjectsData = {
line: string,
closeLabel: string,
readonly title: string,
readonly projects: ReaderLineData[],
};
export type ApplyProjectTransferData = {
readonly machineListDigest: string,
readonly paths: string[],
readonly isSeparateCopy: boolean,
readonly includesHistory: boolean,
};
export type BackupDisk = 'other' | 'same' | 'unknown';
export type BranchMoveOutcome = 'moved' | 'changed' | 'not-forward' | 'loose' | 'elsewhere' | 'unreachable' | 'failed';
export type BreakOffStorageOperationData = {
readonly error: string,
};
export type BundleManifestData = {
readonly bytes: number,
readonly digest: string,
};
export type BundleSource = 'server' | 'terminal' | 'machine' | 'snapshot' | 'depot' | 'snapshot_depot' | 'project' | 'project_return';
export type BundleStatus = 'waiting' | 'checking' | 'ready' | 'refused' | 'published';
export type ChangeProjectCopyData = {
readonly alsoSend: string[],
readonly prepareCommand: string | null,
};
export type ChangeProjectDockerData = {
readonly action: DockerAction,
};
export type ChangeProjectTestsData = {
readonly runsOn: TestsRunOn,
};
export type CheckoutAssignment = {
readonly assignmentInboxId: string,
readonly startCommit: string | null,
};
export type CheckoutChangesData = {
readonly checkoutId: string,
readonly files: string[],
readonly notice: string,
};
export type CheckoutChangesDialog = {
changes: CheckoutChangesData,
};
export type CheckoutLocation = {
readonly role: CheckoutRole,
readonly occurrence: string | null,
readonly assignmentInboxId: string | null,
};
export type CheckoutRole = 'ordinary' | 'reader' | 'native';
export type CheckoutSettings = {
readonly checkoutId: string,
readonly isNew: boolean,
readonly checkoutIds: string[],
};
export type CheckoutStart = {
readonly commit: string | null,
readonly branch: string | null,
readonly isRemoteUnread: boolean,
readonly hasSettings: boolean,
readonly bytes: number | null,
};
export type ChooseProjectTransferData = {
readonly path: string,
readonly isChosen: boolean,
};
export type CloneProjectRepositoryData = {
readonly branch: string,
};
export type CodeProjectDialog = {
createHref: string,
emptyProjectName: string,
createdStep: NextStepData,
cloneLabel: string,
cloneStep: NextStepData,
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type CommitExport = {
readonly outcome: CommitExportOutcome,
readonly bytes: number,
readonly refusedPath: string | null,
};
export type CommitExportOutcome = 'exported' | 'missing' | 'unsafe' | 'too-large';
export type ComposeImages = {
readonly patterns: string[],
};
export type ConnectProjectFolderData = {
readonly folder: string,
};
export type ConnectProjectSetupPage = {
createHref: string,
emptyProjectName: string,
createdStep: NextStepData,
otherAddressNote: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ContentsRecord = {
readonly contents: StorageContentsData | null,
readonly changed: string[],
readonly at: number,
};
export type CopyFolderData = {
readonly machine: string,
readonly folder: string,
};
export type CopySetup = {
readonly copyId: string,
readonly command: string,
readonly name: string,
};
export type CreateProjectCheckoutData = {
readonly mode: FolderMode,
};
export type CreateProjectData = {
readonly name: string,
readonly startsRepository: boolean,
readonly remote?: string,
readonly folder: string | null,
readonly branch: string | null,
};
export type CreateProjectLeftoverData = {
readonly projectName: string,
readonly projectNumber: number,
readonly backups: LeftoverBackupData[],
readonly volumes: LeftoverVolumeData[],
readonly folderGrants: string[],
};
export type CreateProjectStorageData = {
readonly type: StorageType,
readonly location: string,
readonly purpose?: StoragePurpose,
readonly id?: string,
readonly generation?: string,
};
export type CreateProjectTransferData = {
readonly direction: TransferDirection,
readonly machineList: string,
};
export type CreateStorageLockData = {
readonly holderName: string,
};
export type CreateStorageOperationData = {
readonly type: StorageOperationType,
readonly reservedBytes: number,
readonly starterActorId: string | null,
};
export type DeleteProjectData = {
readonly agreedDigest: string | null,
readonly destination: string | null,
};
export type DeleteProjectDialog = {
deletion: ProjectDeletionData,
};
export type DeleteProjectStorageData = {
readonly agreedDigest: string,
};
export type DeleteStorageDialog = {
deletion: ProjectDeletionData,
};
export type DeletedProjectsPage = {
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
export type DockerAction = 'enable' | 'disable';
export type DockerFolderData = {
readonly heading: string,
readonly stateLabel: string,
readonly state: string,
readonly lastUsedLabel: string,
readonly lastUsed: string,
};
export type DockerStoreFolderData = {
readonly storageId: string,
readonly generation: string,
};
export type DockerWriter = {
readonly containerId: string,
readonly actorId: string,
};
export type EarlierInstallListItemData = {
readonly deletion: PageActionData,
readonly parts: EarlierInstallPartData[],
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
export type EarlierInstallPartData = {
readonly key: string,
readonly name: string,
readonly day: string,
readonly size: string | null,
readonly rawName: string,
readonly deletion: PageActionData,
};
export type FilesPlace = {
readonly projectId: string,
readonly agentActorId: string | null,
readonly branch: string | null,
};
export type FolderAccessReading = {
readonly givenIds: string[],
readonly refusals: Record<string, string>,
readonly isWaitingForAgents: boolean,
readonly unconfirmedIds: string[],
};
export type FolderDockerResource = {
readonly id: string,
readonly projectId: string,
readonly storageId: string,
readonly writerId: string | null,
readonly actorId: string | null,
readonly firstActorId: string | null,
readonly generation: string,
readonly status: ProjectDockerStatus,
readonly usedAt: string,
readonly grantVersion: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly hasOtherActors: boolean,
readonly root: ProjectResource | null,
};
export type FolderFile = {
readonly version: string,
readonly text: string,
};
export type FolderInspection = {
readonly faults: string[],
readonly isFinished: boolean,
readonly identity: string | null,
};
export type FolderListingData = {
readonly path: string,
readonly folders: string[],
readonly failure: string | null,
};
export type FolderMatchesData = {
readonly words: string,
readonly folders: string[],
readonly label: string,
readonly noMatchText: string,
readonly failure: string | null,
};
export type FolderMode = 'project-folder' | 'separate-copy' | 'worktree';
export type FolderWorkCollection = {
readonly works: FolderWorkData[],
};
export type FolderWorkData = {
readonly id: string,
readonly actorId: string,
readonly command: string,
readonly status: FolderWorkStatus,
readonly isStopped: boolean,
readonly exitCode: number | null,
readonly input: string | null,
readonly folderMissing: boolean,
readonly isGitTamed: boolean,
};
export type FolderWorkReportData = {
readonly id: string,
readonly status: string,
readonly exit_code?: number,
readonly output?: string,
readonly note?: string,
};
export type FolderWorkStatus = 'waiting' | 'running' | 'ended' | 'not_run' | 'unknown';
export type GitFolder = {
readonly mounts: Mount[],
readonly readMode: string,
readonly source: string,
readonly branch: string | null,
readonly lockReason: string | null,
readonly keptVolume: string | null,
};
export type HeldProjects = {
readonly lines: string[],
readonly worked: undefined | null,
readonly copyId: string | null,
};
export type HostFolderAvailability = {
readonly isAvailable: boolean,
};
export type ImportStatus = 'preparing' | 'filling' | 'filled' | 'failed';
export type Installation = {
readonly id: string,
};
export type KnownMachine = {
readonly name: string | null,
readonly mark: string | null,
};
export type LeftoverBackupData = {
readonly location: string,
readonly digest: string,
readonly keyReference: string,
readonly disk: string,
readonly isRestoreTested: boolean,
readonly madeAt: string,
};
export type LeftoverVolumeData = {
readonly volume: VolumeInspectionData,
readonly agreedFingerprint: string,
};
export type LinkKeyCheck = 'clean' | 'found' | 'unfinished';
export type LinkNoticeData = {
readonly title: string,
readonly text: string,
readonly actions: PageActionData[],
};
export type LinkProjectFolderData = {
readonly code: string,
readonly machine: string,
readonly folder: string,
readonly remote: string | null,
};
export type LinkedFolder = {
readonly projectId: string,
readonly linkKey: string,
readonly path: string | null,
readonly agentActorId: string | null,
readonly branch: string | null,
};
export type LinkedFolderData = {
readonly title: string,
readonly name: string,
readonly line: string,
readonly chatName: string,
readonly chatLine: string,
readonly installers: ProgramInstallerData[],
};
export type LinkedFolderState = 'preparing' | 'not_connected' | 'program_unavailable' | 'service_unreachable';
export type ListedFile = {
readonly mode: string,
readonly blob: string,
readonly bytes: number,
readonly isTracked: boolean,
};
export type ListedFolder = {
readonly head: string | null,
readonly files: Record<string, ListedFile>,
readonly unsupported: string[],
readonly base: Record<string, ListedFile> | null,
readonly digest: string,
};
export type LocalChatStartData = {
words: {
waiting: string,
expires: string,
endedTitle: string,
endedText: string,
},
readonly canConnect: boolean,
readonly createHref: string,
readonly connectingHref: string,
readonly command: string | null,
readonly expiresAt: string | null,
readonly renewal: PageActionData | null,
readonly startedChatHref: string | null,
readonly linked: LinkedFolderData | null,
readonly component: PageComponentData,
readonly isConnecting: boolean,
};
export type MachineName = {
readonly value: string,
};
export type MoveProjectBranchData = {
readonly branch: string,
readonly fromCommit: string,
readonly toCommit: string,
};
export type MoveProjectStorageData = {
readonly location: string,
};
export type NewProjectDialog = {
repositoryChoices?: RepositoryChoicesData,
remoteBranches?: RemoteBranchesData,
form: NewProjectFormData,
createHref: string,
createdStep: NextStepData,
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type NewProjectFormData = {
nameLabel: string,
nameHint: string,
remoteLabel: string,
remoteHint: string,
choiceLabel: string,
choiceSearchLabel: string,
branchLabel: string,
branchSearchLabel: string,
readingBranchesLabel: string,
creatingLabel: string,
};
export type NoteLinkMachineData = {
readonly folder: string,
readonly userId: string,
readonly machineMark: string,
readonly machineName: string | null,
};
export type NoteProjectDockerActorData = {
readonly actorId: string,
readonly isReachedByOthers: boolean,
readonly hasEarlierData: boolean,
};
export type OpenProjectBundleData = {
readonly sourceRunId: string,
readonly readerRunId: string,
readonly branch: string,
readonly source: BundleSource,
readonly requestedCommit?: string,
};
export type PackedBundle = {
readonly commit: string,
readonly manifest: BundleManifestData,
};
export type PackedPrivateFiles = {
readonly manifest: BundleManifestData,
};
export type PreparedCheckoutData = {
readonly commit: string | null,
readonly branch: string | null,
readonly isRemoteUnread: boolean,
readonly hasGitSettings: boolean,
readonly settingsId: string | null,
};
export type ProgramInstallerData = {
readonly value: string,
readonly label: string,
readonly command: string,
};
export type ProjectActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ProjectAnswer = {
readonly folder: ProjectFolderData | null,
readonly file: ProjectFileData | null,
readonly refusal: ProjectReadRefusal | null,
readonly afterWaiting: ProjectReadRefusal | null,
readonly names: ProjectNamesData | null,
readonly text: ProjectTextData | null,
readonly usages: ProjectUsagesData | null,
};
export type ProjectBackupReport = {
readonly values: Record<string, string>,
};
export type ProjectBackupResource = {
readonly id: string,
readonly projectId: string,
readonly storageId: string,
readonly operationId: string,
readonly restoreOperationId: string | null,
readonly generation: string,
readonly location: string | null,
readonly digest: string | null,
readonly keyReference: string | null,
readonly disk: BackupDisk,
readonly isRestoreTested: boolean,
readonly restoreFault: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ProjectResource | null,
};
export type ProjectBundleResource = {
readonly id: string,
readonly projectId: string,
readonly sourceRunId: string,
readonly readerRunId: string,
readonly extrasBundleId: string | null,
readonly branch: string,
readonly requestedCommit: string | null,
readonly commit: string | null,
readonly source: BundleSource,
readonly status: BundleStatus,
readonly manifest: BundleManifestData | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly knownCommit: string | null,
readonly prepareCommand: string | null,
readonly privatePaths: string[],
readonly root: ProjectResource | null,
};
export type ProjectCardData = {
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
export type ProjectCheckoutCardData = {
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
export type ProjectCheckoutResource = {
readonly id: string,
readonly projectId: string,
readonly actorId: string,
readonly storageId: string,
readonly sourceId: string,
readonly operationId: string,
readonly sharedFromId: string | null,
readonly assignmentInboxId: string | null,
readonly settingsId: string | null,
readonly mode: FolderMode,
readonly status: ProjectCheckoutStatus,
readonly generation: string,
readonly startCommit: string | null,
readonly branch: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly role: CheckoutRole,
readonly occurrence: string | null,
readonly sourceGeneration: string,
readonly chosenAt: string,
readonly isRemoteUnread: boolean,
readonly hasGitSettings: boolean,
readonly settingsGeneration: string | null,
readonly measureDueAt: string,
readonly project: ProjectResource | null,
readonly sharedFrom: ProjectCheckoutResource | null,
readonly source: ProjectStorageResource | null,
readonly storage: ProjectStorageResource | null,
readonly isReadOnly: boolean,
};
export type ProjectCheckoutStatus = 'preparing' | 'ready' | 'failed' | 'ended';
export type ProjectCommitData = {
readonly branch: string,
readonly commit: string | null,
};
export type ProjectCopySettingsData = {
readonly alsoSend: string[],
readonly save: PageActionData,
readonly link: PageActionData,
readonly folders: CopyFolderData[],
readonly linkLine: string | null,
readonly prepareCommand: string | null,
};
export type ProjectDeletionData = {
readonly deletion: DeletionData | null,
readonly title: string,
readonly notice: string,
};
export type ProjectDockerData = {
readonly note: string,
readonly diskLabel: string,
readonly disk: string,
readonly folders: DockerFolderData[],
readonly emptyNotice: string,
};
export type ProjectDockerFolder = {
readonly root: string,
readonly storageId: string,
readonly generation: string,
};
export type ProjectDockerStatus = 'off' | 'running' | 'stopped' | 'refused';
export type ProjectEntryData = {
readonly name: string,
readonly type: ProjectEntryType,
readonly isPrivate: boolean,
};
export type ProjectEntryType = 'folder' | 'file' | 'link';
export type ProjectFileData = {
readonly type: ProjectFileType,
readonly version: string,
readonly text: string | null,
readonly media: string | null,
readonly content: string | null,
};
export type ProjectFileType = 'text' | 'picture';
export type ProjectFilesData = {
readonly title: string,
readonly action: PageActionData,
readonly places: ProjectPlaceData[],
readonly rows: ProjectRowData[],
};
export type ProjectFolderAgentResource = {
readonly id: string,
readonly projectId: string,
readonly actorId: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ProjectResource | null,
};
export type ProjectFolderData = {
readonly entries: ProjectEntryData[],
readonly isCut: boolean,
};
export type ProjectFoundFileData = {
readonly path: string,
readonly marks: number[],
};
export type ProjectLeftoverResource = {
readonly id: string,
readonly projectId: string,
readonly actorId: string,
readonly projectName: string,
readonly projectNumber: number,
readonly backups: LeftoverBackupData[],
readonly volumes: LeftoverVolumeData[],
readonly folderGrants: string[],
readonly isCleaned: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly project: ProjectResource | null,
};
export type ProjectLinkResource = {
readonly id: string,
readonly projectId: string,
readonly linkedById: string | null,
readonly status: ProjectLinkStatus,
readonly codeDigest: string | null,
readonly codeExpiresAt: string,
readonly folder: string | null,
readonly remote: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly keyDigest: string | null,
readonly keyIssuedAt: string | null,
readonly machine: string | null,
readonly keepsFiles: boolean,
readonly agentsKeyDigest: string | null,
readonly agentsKeyIssuedAt: string | null,
readonly programsMissingAt: string | null,
readonly root: ProjectResource | null,
};
export type ProjectLinkStatus = 'waiting' | 'linked';
export type ProjectListFilter = 'all' | 'ready';
export type ProjectListItemData = {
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
export type ProjectMomentData = {
readonly time: string,
readonly text: string,
};
export type ProjectMovesData = {
readonly line?: string,
readonly actions: PageActionData[],
};
export type ProjectNamesData = {
readonly files: ProjectFoundFileData[],
readonly more: number,
readonly listed: number,
readonly isReading: boolean,
readonly isCut: boolean,
readonly isRestarted: boolean,
readonly next: string | null,
};
export type ProjectNamesSought = {
readonly query: string,
readonly recent: string[],
readonly folder: string | null,
readonly near: string | null,
readonly cursor: string | null,
readonly withBuilt: boolean,
readonly again: boolean,
};
export type ProjectNoticeData = {
readonly tone: StateTone,
readonly title: string,
readonly text: string,
readonly command?: string,
readonly actions: PageActionData[],
};
export type ProjectPageData = {
readonly state: ReaderStateData,
readonly facts: string[],
readonly notices: ProjectNoticeData[],
readonly waysTitle: string,
readonly ways: WayData[],
readonly files?: ProjectFilesData,
readonly agents?: ProjectSectionData,
readonly chats?: ProjectSectionData,
readonly docker?: ProjectSectionData,
readonly tests?: ProjectSectionData,
readonly backups?: ProjectSectionData,
readonly momentsTitle: string,
readonly moments: ProjectMomentData[],
readonly factsTitle: string,
readonly fields: ReaderFieldData[],
readonly removal?: ProjectSectionData,
readonly hasWatchedComputer: boolean,
readonly tabs: ProjectTabData[],
readonly choices: ProjectSelectData[],
};
export type ProjectPlaceData = {
readonly key: string,
readonly icon: Icon,
readonly name: string,
readonly isEmpty: boolean,
readonly state?: ReaderStateData,
readonly location?: string,
readonly note?: string,
readonly command?: ReaderFieldData,
readonly commit?: ProjectCommitData,
readonly space?: UsageData,
readonly moves?: ProjectMovesData,
readonly actions: PageActionData[],
};
export type ProjectQuestion = {
readonly type: ProjectQuestionType,
readonly path: string,
readonly sought: ProjectNamesSought | null,
readonly changed: string[],
readonly isLost: boolean,
readonly text: ProjectTextSought | null,
readonly usages: ProjectUsagesSought | null,
};
export type ProjectQuestionType = 'folder' | 'file' | 'names' | 'changed' | 'text' | 'usages';
export type ProjectReadRefusal = 'malformed' | 'private' | 'link' | 'missing' | 'too_large' | 'binary' | 'unreadable' | 'preparing' | 'not_connected' | 'without_files' | 'copy_away' | 'copy_gone' | 'program_unavailable' | 'service_unreachable' | 'not_able';
export type ProjectResource = {
readonly id: string,
readonly actorId: string,
readonly joinedProjectId: string | null,
readonly number: number,
readonly name: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isDockerAllowed: boolean,
readonly remote: string | null,
readonly shortName: string,
readonly branch: string | null,
readonly alsoSend: string[],
readonly testsRunOn: TestsRunOn,
readonly backups: ProjectBackupResource[] | null,
readonly checkouts: ProjectCheckoutResource[] | null,
readonly dockerStores: FolderDockerResource[] | null,
readonly folderAgents: ProjectFolderAgentResource[] | null,
readonly folderStorage: ProjectStorageResource | null,
readonly folderStorages: ProjectStorageResource[] | null,
readonly foldersAwaitingAccess: ProjectStorageResource[] | null,
readonly joinedProject: ProjectResource | null,
readonly joinedProjects: ProjectResource[] | null,
readonly lastBackup: ProjectBackupResource | null,
readonly lastFill: StorageOperationResource | null,
readonly lastOperation: StorageOperationResource | null,
readonly link?: ProjectLinkResource | null,
readonly links: ProjectLinkResource[] | null,
readonly newestVolumeStorage?: ProjectStorageResource | null,
readonly operations: StorageOperationResource[] | null,
readonly preparingOperation: StorageOperationResource | null,
readonly readySources: ProjectStorageResource[] | null,
readonly recentBackups: ProjectBackupResource[] | null,
readonly recentCopies: ProjectCheckoutResource[] | null,
readonly recentMoves: StorageOperationResource[] | null,
readonly recentTransfers: ProjectTransferResource[] | null,
readonly repositoryStorages: ProjectStorageResource[] | null,
readonly runningBackup: StorageOperationResource | null,
readonly runningOperations: StorageOperationResource[] | null,
readonly storageLocks: StorageLockResource[] | null,
readonly storages: ProjectStorageResource[] | null,
readonly transfers: ProjectTransferResource[] | null,
readonly volumeStorages: ProjectStorageResource[] | null,
readonly workingCheckouts: ProjectCheckoutResource[] | null,
readonly writtenBackups: ProjectBackupResource[] | null,
readonly folderLocation: string | null,
};
export type ProjectRowData = {
readonly key: string,
readonly text: string,
readonly line?: string,
readonly note?: string,
readonly state?: ReaderStateData,
readonly badge?: BadgeData,
readonly href?: string,
readonly icon?: Icon,
readonly actions: PageActionData[],
};
export type ProjectSectionData = {
readonly title: string,
readonly count?: number,
readonly action?: PageActionData,
readonly switch?: ProjectSwitchData,
readonly text?: string,
readonly rows: ProjectRowData[],
};
export type ProjectSelectData = {
readonly key: string,
readonly label: string,
readonly value: string,
readonly options: ProjectSelectOptionData[],
readonly save: string,
readonly linkLabel: string,
readonly linkHref: string,
};
export type ProjectSelectOptionData = {
readonly value: string,
readonly label: string,
};
export type ProjectShowPage = {
reader: RecordReaderData,
copySettings: ProjectCopySettingsData | null,
sections: ProjectPageData,
isMachineOnline: boolean,
recordSettings: ReaderSettingData[],
recordActions: ReaderActionsData,
recordOwners: ReaderAdditionData,
recordAdditions: ReaderAdditionData,
recordMarks: ReaderTitleExtensionData[],
recordComments: ReaderAdditionData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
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
export type ProjectSource = {
readonly type: undefined,
readonly location: string | null,
};
export type ProjectStorageResource = {
readonly id: string,
readonly projectId: string,
readonly type: StorageType,
readonly location: string,
readonly generation: string,
readonly status: ProjectStorageStatus,
readonly freeBytes: number | null,
readonly totalBytes: number | null,
readonly checkedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly volume: VolumeInspectionData | null,
readonly note: string | null,
readonly identity: string | null,
readonly purpose: StoragePurpose,
readonly format: number,
readonly activeCheckouts: ProjectCheckoutResource[],
readonly fills: StorageOperationResource[],
readonly makingOperations: StorageOperationResource[],
readonly preparingCheckouts: ProjectCheckoutResource[],
readonly repositoryPreparations: StorageOperationResource[],
readonly root: ProjectResource | null,
readonly runningFills: StorageOperationResource[],
readonly runningOperations: StorageOperationResource[],
readonly runningUnlinks: StorageOperationResource[],
readonly testedBackups: ProjectBackupResource[],
readonly unsharedCheckouts: ProjectCheckoutResource[],
readonly volumePreparations: StorageOperationResource[],
readonly awaitsAccess: boolean,
};
export type ProjectStorageStatus = 'not-checked' | 'ready' | 'missing' | 'changed' | 'waiting-for-access' | 'refused' | 'unlinking' | 'waiting-for-files' | 'deleting' | 'failed';
export type ProjectSwitchData = {
readonly isOn: boolean,
readonly word: string,
readonly action: PageActionData,
};
export type ProjectTabData = {
readonly label: string,
readonly href: string,
};
export type ProjectTextData = {
readonly matches: ProjectTextMatchData[],
readonly searched: number,
readonly total: number,
readonly skipped: number,
readonly isReading: boolean,
readonly isCut: boolean,
readonly next: string | null,
};
export type ProjectTextMatchData = {
readonly path: string,
readonly line: number,
readonly text: string,
readonly marks: number[],
};
export type ProjectTextSought = {
readonly query: string,
readonly folder: string | null,
readonly cursor: string | null,
readonly matchCase: boolean,
readonly wholeWords: boolean,
readonly withBuilt: boolean,
readonly ending: string | null,
};
export type ProjectTransferResource = {
readonly id: string,
readonly projectId: string,
readonly operationId: string | null,
readonly direction: TransferDirection,
readonly status: ProjectTransferStatus,
readonly machineList: string,
readonly machineListDigest: string,
readonly serverListDigest: string | null,
readonly base: string | null,
readonly includesHistory: boolean,
readonly preview: TransferPreviewData | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly chosenPaths: string[],
readonly isSeparateCopy: boolean,
readonly leftPaths: string[],
readonly root: ProjectResource | null,
};
export type ProjectTransferStatus = 'completed' | 'failed' | 'incomplete' | 'previewed' | 'previewing' | 'ready' | 'sending';
export type ProjectUsageData = {
readonly path: string,
readonly line: number,
readonly text: string,
readonly marks: number[],
readonly role: ProjectUsageRole,
readonly doubt: ProjectUsageDoubt | null,
};
export type ProjectUsageDoubt = 'ambiguous_import' | 'declared_type' | 'unknown_receiver' | 'no_namespace' | 'unresolved_import';
export type ProjectUsageRole = 'definition' | 'import' | 'new' | 'type' | 'extends' | 'trait' | 'attribute' | 'static_call' | 'call' | 'access' | 'named';
export type ProjectUsagesData = {
readonly subjects: string[],
readonly rows: ProjectUsageData[],
readonly searched: number,
readonly total: number,
readonly skipped: number,
readonly isReading: boolean,
readonly isCut: boolean,
readonly next: string | null,
};
export type ProjectUsagesSought = {
readonly file: string,
readonly line: number,
readonly column: number,
readonly choice: number,
readonly cursor: string | null,
};
export type ProjectsIndexPage = {
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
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
export type ProjectsPageLayout = {
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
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
export type ReconnectProjectStorageData = {
readonly folder: string,
};
export type RecordStorageInspectionData = {
readonly inspections: StorageInspectionData[],
};
export type RecordUnusedVolumesData = {
readonly volumes: UnusedVolumeData[],
};
export type RecordVolumeSizesData = {
readonly sizes: Record<string, number>,
};
export type ReleaseProjectDockerData = {
readonly container: string,
};
export type RemoteBranchesData = {
readonly remote: string,
readonly branches: string[],
readonly failure: string | null,
};
export type RepositoryChoiceData = {
readonly value: string,
readonly label: string,
readonly note: string,
};
export type RepositoryChoicesData = {
readonly choices: RepositoryChoiceData[],
readonly failure: string | null,
readonly loading: string | null,
};
export type RepositoryHost = {
readonly name: string,
readonly icon: Icon,
readonly repository: string,
readonly href: string,
};
export type RequestFolderAccessData = {
readonly folder: string,
};
export type ReturnedBundle = {
readonly runId: string,
readonly commit: string | null,
readonly digest: string | null,
};
export type SetupProjectData = {
readonly projectId: string,
};
export type ShownLinkData = {
readonly codeExpiresAt: number,
};
export type StartAgentCheckoutData = {
readonly mode: WorkspaceMode,
readonly project?: string,
readonly commit?: string,
};
export type StorageContentsData = {
readonly entries: StorageEntryData[],
readonly fingerprint: string,
};
export type StorageEntryData = {
readonly type: StorageEntryType,
readonly name: string,
readonly amount: number,
};
export type StorageEntryType = 'staged' | 'changed' | 'new' | 'ignored' | 'commits' | 'side' | 'stash' | 'reflog';
export type StorageInspectionData = {
readonly storageId: string,
readonly generation: string,
readonly status: ProjectStorageStatus,
readonly freeBytes: number | null,
readonly totalBytes: number | null,
readonly note: string | null,
readonly identity: string | null,
};
export type StorageLockResource = {
readonly id: string,
readonly projectId: string,
readonly storageId: string,
readonly actorId: string,
readonly holderName: string,
readonly location: string,
readonly identity: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly isTurnOver: boolean,
readonly root: ProjectResource | null,
};
export type StorageOperationResource = {
readonly id: string,
readonly projectId: string,
readonly storageId: string,
readonly sourceId: string | null,
readonly starterActorId: string | null,
readonly type: StorageOperationType,
readonly generation: string,
readonly progress: number,
readonly status: StorageOperationStatus,
readonly outcome: string | null,
readonly reservedBytes: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly agreedFiles: StorageContentsData | null,
readonly failedTries: number,
readonly backups: ProjectBackupResource[],
readonly checkouts: ProjectCheckoutResource[],
readonly restoredBackups: ProjectBackupResource[],
readonly root: ProjectResource | null,
readonly transfers: ProjectTransferResource[],
};
export type StorageOperationStateData = {
readonly status: StorageOperationStatus,
readonly progress: number,
readonly outcome: string | null,
};
export type StorageOperationStatus = 'running' | 'done' | 'failed';
export type StorageOperationType = 'prepare-volume' | 'prepare-checkout' | 'prepare-repository' | 'unlink' | 'fill' | 'backup' | 'restore' | 'delete' | 'copy' | 'transfer' | 'first-transfer';
export type StoragePurpose = 'repository' | 'separate-copy' | 'worktree' | 'restore-test' | 'restore' | 'move' | 'previous' | 'clean-copies';
export type StorageStepResultData = {
readonly volume: VolumeInspectionData | null,
readonly writtenBackup: WrittenBackupData | null,
readonly testedRestore: TestedRestoreData | null,
readonly preparedCheckout: PreparedCheckoutData | null,
};
export type StorageType = 'folder' | 'volume';
export type TerminalProjectDialog = {
startSection: LocalChatStartData,
layout: SetupStepLayoutData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type TerminalSetupPage = {
startSection: LocalChatStartData,
backHref: string,
cancelHref: string,
backLabel: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type TestedRestoreData = {
readonly isRestoreTested: boolean,
readonly restoreFault?: string,
};
export type TestsRunOn = 'your_machines' | 'beside_agent';
export type TransferChangeData = {
readonly path: string,
readonly type: TransferChangeType,
readonly bytes: number,
readonly isTracked: boolean,
readonly isModeOnly: boolean,
};
export type TransferChangeType = 'added' | 'changed' | 'changed_on_both_sides' | 'deleted';
export type TransferChoiceData = {
readonly path: string,
readonly change: string,
readonly size: string,
readonly isChosen: boolean,
readonly choiceAction: PageActionData,
};
export type TransferDirection = 'get' | 'send';
export type TransferPreviewData = {
readonly sending: TransferChangeData[],
readonly getting: TransferChangeData[],
readonly unsupported: string[],
};
export type TransferStep = 'comparing' | 'choosing' | 'moving' | 'completed' | 'failed';
export type TransferViewData = {
readonly direction: string,
readonly title: string,
readonly line: string,
readonly command: string,
readonly choices: TransferChoiceData[],
readonly unsupported: string[],
};
export type UnusedFilesFilter = 'all' | 'lost' | 'remakeable' | 'unrecognised';
export type UnusedFilesPage = {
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
export type UnusedVolumeData = {
readonly name: string,
readonly fault: VolumeFault,
readonly madeAt: string,
readonly projectId?: string,
readonly inspection?: VolumeInspectionData,
readonly scratchVolumeId?: string,
readonly agentName?: string,
readonly installationId?: string,
};
export type UnusedVolumeListItemData = {
readonly rawName: string,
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
export type UnusedVolumeResource = {
readonly id: string,
readonly projectId: string | null,
readonly scratchVolumeId: string | null,
readonly installationId: string | null,
readonly name: string,
readonly fault: VolumeFault,
readonly madeAt: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly inspection: VolumeInspectionData | null,
readonly agentName: string | null,
readonly sizeBytes: number | null,
readonly lookDueAt: string,
readonly project: ProjectResource | null,
};
export type UpdateProjectData = {
readonly name?: string,
readonly folder?: string,
readonly remote?: string,
readonly shortName?: string,
};
export type UpdateProjectTransferData = {
readonly status: ProjectTransferStatus,
readonly serverListDigest?: string,
readonly base?: string,
readonly preview?: TransferPreviewData,
readonly leftPaths?: string[],
};
export type UpdateStorageOperationData = {
readonly state: StorageOperationStateData,
readonly result: StorageStepResultData,
};
export type VolumeContent = 'project-folder' | 'project-copy' | 'project-docker' | 'agent-files' | 'temporary-files' | 'backup-test';
export type VolumeFault = 'not-recorded' | 'other-labels' | 'not-current' | 'left-after-work' | 'agent-deleted' | 'other-journal';
export type VolumeRoom = {
readonly neededBytes: number,
};
export type WorkingAgent = {
readonly actorId: string,
readonly name: string,
readonly place: string,
readonly isWriting: boolean,
readonly state: ReaderStateData | null,
readonly review: PageActionData | null,
readonly startedAt: undefined | null,
readonly badge: BadgeData | null,
};
export type WorkspaceMode = 'direct' | 'worktree';
export type WorktreeRemains = {
readonly state: WorktreeState,
readonly contents: StorageContentsData,
};
export type WorktreeState = {
readonly files: string[],
readonly commits: string[],
};
export type WriteFolderFileData = {
readonly filePath: string,
readonly version: string,
readonly text: string,
readonly replace?: string,
};
export type WrittenBackupData = {
readonly location: string,
readonly digest: string,
readonly keyReference: string,
readonly disk: BackupDisk,
};
export const bundleManifestLimits = {
    "bytes": 9223372036850581503
}
export const changeProjectCopyLimits = {
    "prepareCommand": 4096
}
export const cloneProjectRepositoryLimits = {
    "branch": 250
}
export const connectProjectFolderLimits = {
    "folder": 1000
}
export const createProjectLimits = {
    "name": 120,
    "remote": 1000,
    "folder": 400,
    "branch": 250
}
export const createProjectTransferLimits = {
    "machineList": 16777216
}
export const linkProjectFolderLimits = {
    "machine": 255,
    "folder": 1000,
    "remote": 1000
}
export const moveProjectBranchLimits = {
    "branch": 255
}
export const noteLinkMachineLimits = {
    "folder": 1000,
    "machineMark": 64,
    "machineName": 255
}
export const preparedCheckoutLimits = {
    "branch": 250
}
export const reconnectProjectStorageLimits = {
    "folder": 1000
}
export const requestFolderAccessLimits = {
    "folder": 1000
}
export const updateProjectLimits = {
    "name": 120,
    "folder": 400,
    "remote": 1000
}
