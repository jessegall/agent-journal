import { SetupHeaderData, SetupStepLayoutData, FolderMode, ListResultsData, ListFrameData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, ReaderSectionData, PageActionData, CreationFormData, Icon, ReaderStateData, RecordCardStatus, PageComponentData, MenuData, ReaderFieldData, TextBlockData, RecordReaderData, VolumeInspectionData } from '../core';
export type BackupDisk = 'other' | 'same' | 'unknown';
export type CheckoutChangesData = {
readonly checkoutId: string,
readonly files: string[],
};
export type CheckoutStart = {
readonly commit: string,
readonly branch: string,
};
export type ConfirmProjectBackupData = {
readonly location: string,
readonly digest: string,
readonly keyReference: string,
readonly disk: BackupDisk,
};
export type ConfirmProjectCheckoutData = {
readonly commit: string,
readonly branch: string,
};
export type ConnectProjectSetupPage = {
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type CreateProjectCheckoutData = {
readonly mode: FolderMode,
};
export type CreateProjectData = {
readonly name: string,
readonly folder: string,
};
export type CreateProjectStorageData = {
readonly type: StorageType,
readonly location: string,
};
export type CreateStorageLockData = {
readonly holderName: string,
};
export type CreateStorageOperationData = {
readonly type: StorageOperationType,
readonly reservedBytes: number,
};
export type DeleteProjectData = {
readonly agreedDigest: string,
};
export type DeleteProjectStorageData = {
readonly agreedDigest: string,
};
export type DeletedProjectsPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type DeletionData = {
readonly recordId: string,
readonly title: string,
readonly line: string,
readonly sections: ReaderSectionData[],
readonly deleteAction: PageActionData,
};
export type FolderInspection = {
readonly identity: string,
readonly faults: string[],
readonly isFinished: boolean,
};
export type FolderSetupPage = {
bridgeNote: string,
pickerTitle: string,
searchLabel: string,
loadingText: string,
emptyText: string,
noChosenText: string,
selectLabel: string,
cancelLabel: string,
tryAgainLabel: string,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
isBridgeOn: boolean,
homeFolder: string,
rootLabel: string,
connectHref: string,
commandHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type LocalProjectSetupPage = {
steps?: string[],
continueLabel: string,
commandLine: string,
showLabel: string,
copyLabel: string,
copiedLabel: string,
waitingLabel: string,
bridgeNote: string,
expiresLabel: string,
command: string,
expiresAt: string,
isLinked?: boolean,
nextHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type ProjectActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ProjectBackupReport = {
readonly values: Record<string, string>,
};
export type ProjectBackupResource = {
readonly id: string,
readonly projectId: string,
readonly storageId: string,
readonly location: string | null,
readonly digest: string | null,
readonly disk: BackupDisk,
readonly isRestoreTested: boolean,
readonly restoreFault: string | null,
};
export type ProjectCardData = {
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: string | null,
};
export type ProjectChangesData = {
readonly checkouts: CheckoutChangesData[],
};
export type ProjectCheckoutCardData = {
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
readonly contextMenu: string | null,
};
export type ProjectCheckoutResource = {
readonly id: string,
readonly projectId: string,
readonly actorId: string,
readonly storageId: string,
readonly mode: FolderMode,
readonly status: ProjectCheckoutStatus,
readonly startCommit: string,
readonly branch: string,
};
export type ProjectCheckoutStatus = 'preparing' | 'ready' | 'failed' | 'ended';
export type ProjectDeletionsData = {
readonly deletions: DeletionData[],
};
export type ProjectLinkResource = {
readonly id: string,
readonly projectId: string,
readonly status: ProjectLinkStatus,
readonly folder: string | null,
readonly remote: string | null,
};
export type ProjectLinkStatus = 'waiting' | 'reported' | 'linked';
export type ProjectListItemData = {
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
export type ProjectReaderData = {
readonly title: string,
readonly meta?: string,
readonly subtitle?: string,
readonly state?: ReaderStateData,
readonly contextMenu: string | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly textBlocks: TextBlockData[],
readonly sections: ReaderSectionData[],
};
export type ProjectResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
};
export type ProjectShowPage = {
reader?: RecordReaderData,
changes?: ProjectChangesData,
deletions?: ProjectDeletionsData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ProjectStorageResource = {
readonly id: string,
readonly projectId: string,
readonly type: StorageType,
readonly location: string,
readonly generation: string,
readonly status: ProjectStorageStatus,
};
export type ProjectStorageStatus = 'not-checked' | 'ready' | 'missing' | 'changed' | 'waiting-for-access' | 'refused' | 'unlinking' | 'waiting-for-files' | 'deleting';
export type ProjectsConnectedSetupPage = {
anotherLabel: string,
projectNames?: string[],
anotherHref: string,
nextHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type ProjectsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ProjectsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ReadySetupPage = {
nextHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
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
export type RequestFolderAccessData = {
readonly folder: string,
};
export type SetupProjectData = {
readonly projectId: string,
};
export type StorageContentsData = {
readonly entries: StorageEntryData[],
};
export type StorageEntryData = {
readonly type: StorageEntryType,
readonly name: string,
readonly amount: number,
};
export type StorageEntryType = 'staged' | 'changed' | 'new' | 'ignored' | 'side' | 'stash' | 'reflog';
export type StorageInspectionData = {
readonly storageId: string,
readonly status: ProjectStorageStatus,
readonly freeBytes: number | null,
readonly totalBytes: number | null,
readonly note: string,
readonly identity: string,
};
export type StorageLockResource = {
readonly id: string,
readonly projectId: string,
readonly storageId: string,
readonly actorId: string,
readonly holderName: string,
readonly location: string,
readonly identity: string | null,
};
export type StorageOperationResource = {
readonly id: string,
readonly projectId: string,
readonly type: StorageOperationType,
readonly status: StorageOperationStatus,
readonly progress: number,
readonly outcome: string,
};
export type StorageOperationStatus = 'running' | 'done' | 'failed';
export type StorageOperationType = 'prepare-volume' | 'prepare-checkout' | 'unlink' | 'fill' | 'move-into-volume' | 'backup' | 'restore' | 'delete' | 'copy';
export type StorageType = 'folder' | 'volume';
export type UnusedFilesFilter = '' | 'lost' | 'remakeable' | 'unrecognised';
export type UnusedFilesPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type UnusedVolumeData = {
readonly name: string,
readonly fault: VolumeFault,
readonly madeAt: string,
readonly projectId?: string,
readonly inspection?: VolumeInspectionData,
};
export type UnusedVolumeListItemData = {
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
export type UnusedVolumeResource = {
readonly id: string,
readonly name: string,
readonly fault: VolumeFault,
readonly madeAt: string,
};
export type UpdateProjectBackupData = {
readonly isRestoreTested: boolean,
readonly restoreFault?: string,
};
export type UpdateProjectData = {
readonly name?: string,
readonly folder?: string,
};
export type UpdateProjectLinkData = {
readonly code: string,
readonly machine: string,
readonly folder: string,
readonly remote: string | null,
};
export type UpdateStorageOperationData = {
readonly status: StorageOperationStatus,
readonly progress: number,
readonly outcome: string,
readonly volume: VolumeInspectionData | null,
};
export type VolumeFault = 'not-recorded' | 'other-labels' | 'not-current' | 'left-after-work';
export type WriteProjectInstructionsData = {
readonly path: string,
readonly seenHash: string,
readonly text: string,
};
