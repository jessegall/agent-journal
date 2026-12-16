import { StagedFile, Icon, PageActionData, ReaderStateData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, RecordReaderData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
export type ArchiveReview = {
readonly expectedVersion: number,
readonly blockerCount: number,
readonly firstBlockers: string[],
};
export type AttemptObservation = {
readonly operation: AttemptOperation,
readonly queuedVersion: number,
readonly number: number,
readonly secret: string,
readonly release: string,
readonly step: string | null,
readonly check: ProgramCheckData | null,
readonly imageDigest: string | null,
readonly installFailed: boolean,
};
export type AttemptOperation = 'claim' | 'checkpoint' | 'finish';
export type AttemptOutcomeData = {
readonly status: BuildStatus,
readonly withheldTools: string[],
readonly imageDigest: string | null,
readonly proofDigest: string | null,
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
readonly baseCommands: string[],
readonly deadline: string,
};
export type CatalogChange = {
readonly previous: undefined | null,
readonly review: EntryReview,
};
export type CheckStatus = 'passed' | 'failed' | 'interrupted' | 'not_run';
export type CopyToolkitEntryData = {
readonly revision: number,
readonly key: string,
readonly name: string,
readonly exports: Record<string, string>,
readonly preview: string,
};
export type CreateToolkitEntryData = {
readonly key: string,
readonly name: string,
readonly definition: EntryDefinitionData,
readonly preview: string,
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
readonly expectedVersion: number,
readonly fingerprint: string,
readonly givenFingerprint: string,
readonly isKeyTaken: boolean,
};
export type EntryType = 'toolkit' | 'tool' | 'step';
export type FrozenEntryData = {
readonly reference: EntryReferenceData,
readonly name: string,
readonly origin: EntryOrigin,
readonly definition: EntryDefinitionData,
};
export type InstallStepData = {
readonly requires: EntryReferenceData[],
readonly platforms: string[],
readonly source: StepSource,
readonly recipeDigest: string,
readonly inputs: Record<string, any>,
};
export type ProgramCheckData = {
readonly key: string,
readonly essential: boolean,
readonly tool: string,
readonly alias: string,
readonly expectedPath: string,
readonly resolvedPath: string | null,
readonly status: CheckStatus,
readonly exitCode: number | null,
readonly elapsedMs: number,
readonly tail: string,
readonly droppedBytes: number,
readonly droppedLines: number,
};
export type ReleaseFile = {
readonly platform: string,
readonly url: string,
readonly sha256: string,
readonly member: string | null,
readonly memberSha256: string,
readonly target: string,
};
export type SaveToolkitSelectionData = {
readonly version: number,
readonly mode: SelectionMode,
readonly chosen: EntryReferenceData[],
readonly preview: string,
readonly restoreVersion: number,
};
export type SelectionMode = 'save' | 'draft' | 'discard' | 'restore';
export type SelectionReview = {
readonly profileId: string,
readonly profileName: string,
readonly mode: SelectionMode,
readonly expectedVersion: number,
readonly manifest: ToolkitManifestData,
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
export type TargetChange = {
readonly isProfileGone: boolean,
readonly provider: string | null,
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
export type ToolkitAttemptResource = {
readonly id: string,
readonly number: number,
readonly status: BuildStatus,
};
export type ToolkitBuildResource = {
readonly id: string,
readonly profileId: string,
readonly profileName: string,
readonly choiceVersion: number,
readonly status: BuildStatus,
readonly version: number,
};
export type ToolkitCheckResource = {
readonly id: string,
readonly attemptNumber: number,
readonly checkKey: string,
readonly tool: string,
readonly alias: string,
readonly status: CheckStatus,
};
export type ToolkitChoiceResource = {
readonly id: string,
readonly number: number,
readonly profileName: string,
readonly digest: string,
};
export type ToolkitDefinitionData = {
readonly tools: EntryReferenceData[],
readonly includes: EntryReferenceData[],
};
export type ToolkitEntryListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly contextMenu: string | null,
readonly actions: PageActionData[],
readonly section: string | null,
};
export type ToolkitEntryReaderData = {
readonly title: string,
readonly icon?: Icon,
readonly meta?: string,
readonly subtitle?: string,
readonly state?: ReaderStateData,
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
};
export type ToolkitEntryResource = {
readonly id: string,
readonly key: string,
readonly type: EntryType,
readonly origin: EntryOrigin,
readonly name: string,
readonly version: number,
};
export type ToolkitEntryShowPage = {
reader?: RecordReaderData,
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
};
export type ToolkitListFilter = '' | 'tools' | 'steps' | 'local';
export type ToolkitManifestData = {
readonly chosen: EntryReferenceData[],
readonly entries: FrozenEntryData[],
readonly stepKeys: string[],
readonly digest: string,
};
export type ToolkitRevisionResource = {
readonly id: string,
readonly number: number,
readonly name: string,
readonly digest: string,
};
export type ToolkitSelectionResource = {
readonly id: string,
readonly profileId: string,
readonly version: number,
readonly appliedVersion: number,
};
export type ToolkitVersionData = {
readonly version: number,
};
export type ToolkitsIndexPage = {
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
};
export type ToolkitsPageLayout = {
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
};
export type UpdateToolkitEntryData = {
readonly version: number,
readonly name: string,
readonly definition: EntryDefinitionData,
readonly preview: string,
};
