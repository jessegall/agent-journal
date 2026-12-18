import { PageActionData, ReaderStateData, PageActionSetData, Icon, UsageData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, PageLinkData, StagedFile, RecordReaderData, CreationFormData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData } from '../core';
import { ActorResource } from '../actors';
import { ProfileResource } from '../profiles';
export type AddableToolkitsData = {
readonly title: string,
readonly newToolkit: PageActionData,
readonly items: ToolkitEntryListItemData[],
};
export type ArchiveFileData = {
readonly member: string,
readonly command: string,
readonly arguments: string,
readonly sha256: string | null,
};
export type ArchiveFindingsData = {
readonly programs: ArchiveFileData[],
readonly problem: string | null,
};
export type ArchiveMember = {
readonly path: string,
readonly bytes: number,
};
export type ArchiveReview = {
readonly expectedVersion: number,
readonly blockerCount: number,
readonly firstBlockers: string[],
};
export type ArchiveStatus = 'checking' | 'checked' | 'refused' | 'saved';
export type ArchiveVerificationData = {
readonly status: ArchiveStatus,
readonly line: string,
readonly save: PageActionData,
readonly name: string,
readonly url: string,
readonly sha256: string,
readonly platform: string,
readonly programs: ArchiveFileData[],
};
export type ArrangeToolkitSelectionData = {
readonly arrangement: string[],
};
export type AttemptObservation = {
readonly operation: AttemptOperation,
readonly queuedVersion: number,
readonly number: number,
readonly secret: string,
readonly release: string,
readonly step: string | null,
readonly probe: ProgramProbeData | null,
readonly imageDigest: string | null,
readonly hasFailedInstall: boolean,
readonly output: string | null,
};
export type AttemptOperation = 'claim' | 'checkpoint' | 'finish';
export type AttemptOutcomeData = {
readonly status: BuildStatus,
readonly refusedTools: string[],
readonly imageDigest: string | null,
readonly proofDigest: string | null,
};
export type AvailableProgram = {
readonly tool: string,
readonly name: string,
readonly path: string,
readonly arguments: string[],
readonly isEssential: boolean,
readonly isInstalled: boolean,
};
export type BoundedProgramOutput = {
readonly droppedBytes: number,
readonly droppedLines: number,
readonly tail: string | null,
};
export type BuildRequest = {
readonly profileId: string,
readonly profileName: string,
readonly choiceVersion: number,
readonly selectionDigest: string,
readonly target: BuildTargetData,
readonly targetDigest: string,
};
export type BuildStatus = 'queued' | 'building' | 'checking' | 'ready' | 'partial' | 'failed' | 'interrupted';
export type BuildTargetData = {
readonly machine: string,
readonly platform: string,
readonly provider: string,
readonly providerDigest: string,
readonly providerImage: string,
readonly renderer: string,
readonly policy: string,
};
export type BuildWork = {
readonly buildId: string,
readonly number: number,
readonly secret: string,
readonly release: string,
readonly provider: string,
readonly platform: string,
readonly steps: FrozenEntryData[],
readonly exports: Record<string, string>,
readonly programs: AvailableProgram[],
readonly baseCommands: string[],
readonly deadline: string,
};
export type CatalogueChange = {
readonly previous: undefined | null,
readonly review: EntryReview,
};
export type CopyToolkitEntryData = {
readonly name: string,
readonly commands: Record<string, string>,
readonly revision?: number,
readonly preview?: string,
};
export type CreateToolkitEntryData = {
readonly name: string,
readonly contents: string[],
readonly tool?: NewToolData,
readonly preview?: string,
};
export type EntryChange = {
readonly version: number,
readonly name: string,
readonly definition: EntryDefinitionData,
readonly preview: string | null,
};
export type EntryCopy = {
readonly revision: number,
readonly key: string,
readonly name: string,
readonly exports: Record<string, string>,
readonly preview: string | null,
};
export type EntryCreation = {
readonly key: string,
readonly name: string,
readonly definition: EntryDefinitionData,
readonly preview: string | null,
};
export type EntryDefinitionData = {
readonly type: EntryType,
readonly value: Record<string, any>,
};
export type EntryLink = {
readonly reference: EntryReferenceData,
readonly type: EntryType,
};
export type EntryOrigin = 'shipped' | 'local';
export type EntryReferenceData = {
readonly key: string,
readonly version: number,
};
export type EntryReview = {
readonly key: string,
readonly origin: EntryOrigin,
readonly name: string,
readonly definition: EntryDefinitionData,
readonly digest: string,
readonly reachableKeys: string[],
readonly commands: string[],
readonly expectedVersion: number,
readonly fingerprint: string,
readonly givenFingerprint: string,
readonly isKeyTaken: boolean,
};
export type EntryTree = {
readonly entries: Record<string, FrozenEntryData>,
};
export type EntryType = 'toolkit' | 'tool' | 'step';
export type FrozenEntryData = {
readonly reference: EntryReferenceData,
readonly name: string,
readonly origin: EntryOrigin,
readonly definition: EntryDefinitionData,
};
export type ImageBlockData = {
readonly key: string,
readonly version: number,
readonly name: string,
readonly commands: ImageCommandData[],
readonly isClashing: boolean,
readonly isBusy: boolean,
readonly mark?: ReaderStateData,
readonly newerVersion?: number,
readonly href: string | null,
readonly note: string | null,
};
export type ImageChoiceData = {
readonly profileId: string,
readonly name: string,
readonly href: string,
readonly hasToolkit: boolean,
};
export type ImageCommandData = {
readonly name: string,
readonly isLeftOut: boolean,
readonly isClashing: boolean,
};
export type ImageData = {
readonly profileId: string,
readonly name: string,
readonly state: ReaderStateData,
readonly runningLine: string,
readonly steps?: ImageStepsData,
readonly repair?: ImageRepairData,
readonly blocks: ImageBlockData[],
readonly baseLine: string,
readonly baseCommands: string[],
readonly saves: ImageSaveData[],
readonly version: number,
readonly saveHref: string,
readonly arrangeHref: string,
readonly actions: PageActionSetData,
readonly statusLine: string | null,
};
export type ImageDraftData = {
readonly chosen: string[],
readonly blocks: ImageBlockData[],
readonly added: string[],
readonly removed: string[],
readonly problem: string | null,
readonly preview: string | null,
};
export type ImageListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly contextMenu: string | null,
readonly actions: PageActionData[],
readonly usageBar?: UsageData,
readonly href: string | null,
};
export type ImageRepairData = {
readonly retry: PageActionData,
readonly previousSave?: number,
readonly output: string,
};
export type ImageSaveData = {
readonly number: number,
readonly title: string,
readonly savedAt: string,
readonly savedBy: string,
readonly isInUse: boolean,
readonly blocks: ImageBlockData[],
};
export type ImageShowPage = {
image?: ImageData,
draft?: ImageDraftData,
addable?: AddableToolkitsData,
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ImageStepsData = {
readonly count: number,
readonly done: number,
readonly line: string,
};
export type ImagesPageLayout = {
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type InstallStepChoiceData = {
readonly key: string,
readonly name: string,
readonly programs: string[],
readonly source: string,
};
export type InstallStepData = {
readonly requires: EntryReferenceData[],
readonly platforms: string[],
readonly source: StepSource,
readonly recipeDigest: string,
readonly inputs: Record<string, any>,
};
export type NamedImage = {
readonly profileId: string,
readonly profileNumber: number,
readonly name: string,
readonly href: string,
readonly version: number,
readonly image: ProfileImage,
};
export type NewImageData = {
readonly title: string,
readonly profileLabel: string,
readonly profilePlaceholder: string,
readonly profileHint: string,
readonly listHref: string,
readonly profiles: PageLinkData[],
readonly newProfile: PageLinkData,
readonly baseLine: string,
readonly baseCommands: string[],
};
export type NewImagePage = {
newImage?: NewImageData,
addable?: AddableToolkitsData,
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type NewToolData = {
readonly step: string,
readonly commands: Record<string, string>,
readonly arguments: string[],
};
export type ProbeStatus = 'passed' | 'failed' | 'interrupted' | 'not_run';
export type ProfileImage = {
readonly stack: FrozenEntryData[],
readonly tree: EntryTree,
readonly build: undefined | null,
};
export type ProfileTarget = {
readonly provider: string | null,
readonly target: BuildTargetData | null,
readonly isBuilt: boolean,
};
export type ProgramProbeData = {
readonly key: string,
readonly isEssential: boolean,
readonly tool: string,
readonly alias: string,
readonly expectedPath: string,
readonly resolvedPath: string | null,
readonly status: ProbeStatus,
readonly exitCode: number | null,
readonly elapsedMs: number,
readonly droppedBytes: number,
readonly droppedLines: number,
readonly tail: string | null,
};
export type ProgramRun = {
readonly isStarted: boolean,
readonly exitCode: number | null,
readonly elapsedMs: number,
readonly printed: string | null,
};
export type RecordAttemptStepData = {
readonly step: string,
};
export type ReleaseFile = {
readonly platform: string,
readonly url: string,
readonly sha256: string,
readonly target: string,
readonly isFromUser: boolean,
readonly member: string | null,
readonly memberSha256: string | null,
};
export type RetryToolkitBuildData = {
readonly version?: number,
};
export type SaveToolkitSelectionData = {
readonly version: number,
readonly mode: SelectionMode,
readonly chosen: string[],
readonly preview?: string,
readonly restoreVersion: number,
};
export type SelectionMode = 'save' | 'draft' | 'discard' | 'restore';
export type SelectionReview = {
readonly profileId: string,
readonly profileName: string,
readonly mode: SelectionMode,
readonly expectedVersion: number,
readonly manifest: ToolkitManifestData,
readonly arrangement: string[],
readonly restoreVersion: number,
readonly fingerprint: string,
readonly givenFingerprint: string,
};
export type ShippedEntryData = {
readonly key: string,
readonly name: string,
readonly definition: EntryDefinitionData,
};
export type StepRecipe = {
readonly dockerfile: string,
readonly reviewedFiles: StagedFile[],
readonly releaseFiles: ReleaseFile[],
};
export type StepSource = 'shipped' | 'archive' | 'base';
export type TarHeader = {
readonly path: string,
readonly bytes: number,
readonly type: string | null,
};
export type TargetChange = {
readonly request: BuildRequest | null,
readonly observation: undefined | null,
};
export type TargetObservation = {
readonly generation: string,
readonly target: BuildTargetData,
};
export type ToolDefinitionData = {
readonly step: EntryReferenceData,
readonly programs: Record<string, string>,
readonly arguments: string[],
readonly group: string,
};
export type ToolEditorData = {
readonly steps: InstallStepChoiceData[],
readonly stepPrograms: Record<string, string[]>,
readonly takenNames: Record<string, string>,
readonly commandOwners: Record<string, string>,
readonly baseCommands: string[],
readonly check: string,
readonly saveHref: string,
readonly toolsHref: string,
readonly archive: PageActionData,
};
export type ToolShowPage = {
reader?: RecordReaderData,
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ToolkitArchiveFormData = {
readonly verificationHref: string,
readonly platforms: string[],
readonly platform: string,
readonly verification?: ArchiveVerificationData,
};
export type ToolkitArchiveResource = {
readonly id: string,
readonly actorId: string,
readonly name: string,
readonly url: string,
readonly sha256: string,
readonly platform: string,
readonly programs: Record<string | number, any>,
readonly status: ArchiveStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly problem: string | null,
};
export type ToolkitAttemptResource = {
readonly id: string,
readonly toolkitBuildId: string,
readonly number: number,
readonly release: string,
readonly steps: string[],
readonly artifactRefs: string[],
readonly status: BuildStatus,
readonly droppedBytes: number,
readonly droppedLines: number,
readonly startedAt: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly leaseHash: string | null,
readonly leaseUntil: string | null,
readonly observedTarget: string | null,
readonly imageDigest: string | null,
readonly proofDigest: string | null,
readonly tail: string | null,
readonly endedAt: string | null,
readonly root: ToolkitBuildResource | null,
};
export type ToolkitBuildResource = {
readonly id: string,
readonly profileId: string,
readonly choiceVersion: number,
readonly targetDigest: string,
readonly profileName: string,
readonly selectionDigest: string,
readonly target: Record<string, any>,
readonly status: BuildStatus,
readonly version: number,
readonly recoveries: number,
readonly availability: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly activeAttempt: number | null,
readonly publishedAttempt: number | null,
readonly queuedAt: string | null,
readonly attempts: ToolkitAttemptResource[],
readonly probes: ToolkitProbeResource[],
readonly selection: ToolkitSelectionResource | null,
};
export type ToolkitCataloguePage = {
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ToolkitCataloguePageLayout = {
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ToolkitChoiceResource = {
readonly id: string,
readonly toolkitSelectionId: string,
readonly number: number,
readonly profileName: string,
readonly manifest: ToolkitManifestData,
readonly digest: string,
readonly actorId: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly restoredFrom: number | null,
readonly root: ToolkitSelectionResource | null,
};
export type ToolkitClash = {
readonly command: string,
readonly rivalName: string,
};
export type ToolkitDefinitionData = {
readonly tools: EntryReferenceData[],
readonly includes: EntryReferenceData[],
};
export type ToolkitEditorData = {
readonly held: string[],
readonly picks: ToolkitPickData[],
readonly saveHref: string,
readonly version: number,
readonly name: string | null,
readonly note: string | null,
};
export type ToolkitEditorReviewData = {
readonly requested: string,
readonly key: string,
readonly commands: string[],
readonly problem: string | null,
readonly preview: string | null,
};
export type ToolkitEntryActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ToolkitEntryListItemData = {
usage?: string,
commands: string[],
summary?: string,
block?: ImageBlockData,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly contextMenu: string | null,
readonly actions: PageActionData[],
readonly usageBar?: UsageData,
readonly href: string | null,
};
export type ToolkitEntryReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: string | null,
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
};
export type ToolkitEntryResource = {
readonly id: string,
readonly key: string,
readonly type: EntryType,
readonly origin: EntryOrigin,
readonly name: string,
readonly version: number,
readonly definition: EntryDefinitionData,
readonly words: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly archivedAt: string | null,
readonly latestRevision: ToolkitRevisionResource | null,
readonly revisions: ToolkitRevisionResource[],
};
export type ToolkitEntryShowPage = {
reader?: RecordReaderData,
position?: ToolkitPositionData,
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ToolkitListFilter = 'toolkits' | 'tools' | 'local';
export type ToolkitManifestData = {
readonly chosen: EntryReferenceData[],
readonly entries: FrozenEntryData[],
readonly stepKeys: string[],
readonly digest: string,
};
export type ToolkitPickData = {
readonly pin: string,
readonly name: string,
readonly type: string,
readonly source: string,
readonly commands: string[],
readonly isTool: boolean,
};
export type ToolkitPositionData = {
readonly block?: ImageBlockData,
readonly images: ImageChoiceData[],
};
export type ToolkitProbeResource = {
readonly id: string,
readonly toolkitBuildId: string,
readonly attemptNumber: number,
readonly probeKey: string,
readonly essential: boolean,
readonly tool: string,
readonly alias: string,
readonly expectedPath: string,
readonly status: ProbeStatus,
readonly elapsedMs: number,
readonly droppedBytes: number,
readonly droppedLines: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly resolvedPath: string | null,
readonly exitCode: number | null,
readonly tail: string | null,
readonly root: ToolkitBuildResource | null,
};
export type ToolkitRevisionResource = {
readonly id: string,
readonly toolkitEntryId: string,
readonly number: number,
readonly name: string,
readonly definition: EntryDefinitionData,
readonly digest: string,
readonly reachableKeys: string[],
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ToolkitEntryResource | null,
};
export type ToolkitSelectionResource = {
readonly id: string,
readonly profileId: string,
readonly version: number,
readonly appliedVersion: number,
readonly appliedKeys: string[],
readonly createdAt: string,
readonly updatedAt: string,
readonly arrangement: string[],
readonly draft: ToolkitManifestData | null,
readonly draftActorId: string | null,
readonly draftAt: string | null,
readonly lastProvider: string | null,
readonly retiredAt: string | null,
readonly choices: ToolkitChoiceResource[],
readonly draftActor: ActorResource | null,
readonly latestChoice: ToolkitChoiceResource | null,
readonly profile: ProfileResource | null,
};
export type ToolkitVersionData = {
readonly version: number,
};
export type ToolkitsIndexPage = {
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ToolkitsPageLayout<TModel> = {
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ToolsPage = {
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type ToolsPageLayout = {
editor?: ToolkitEditorData,
editorReview?: ToolkitEditorReviewData,
toolEditor?: ToolEditorData,
archive?: ToolkitArchiveFormData,
results?: ListResultsData,
frame?: ListFrameData,
landing?: ListLandingData | null,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
openedDialog: string | null,
selectedKey: string | null,
hasTopBar: boolean,
};
export type UpdateToolkitEntryData = {
readonly version: number,
readonly contents: string[],
readonly name?: string,
readonly preview?: string,
};
export type VerifyToolkitArchiveData = {
readonly name: string,
readonly url: string,
readonly sha256: string,
readonly platform: string,
readonly programs: ArchiveFileData[],
};
