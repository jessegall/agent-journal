import { PageActionData, MenuReferenceData, ReaderStateData, Icon, PageComponentData, IconStatus, PageLinkData, ListResultsData, ListFrameData, ListLandingData, WayData, ListFiltersData, DialogDraftData, ListDetailData, BreadcrumbData, SourceImage, ImageSeal, RecordReaderData, ReaderSettingData, ReaderActionsData, ReaderAdditionData, ReaderTitleExtensionData, CreationFormData, DriverMarkData, ListFactsData, MenuData, ReaderFieldData, ReaderPillData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, BadgeData } from '../core';
import { RecordCardStatus, RecordCardValueData } from '../chat';
export type AgentProgramData = {
readonly agentActorId: string,
readonly program: string,
readonly allowedByActorId: string,
};
export type ArchiveDialog = {
archive: ToolkitArchiveFormData,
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
readonly archive: ToolkitArchiveResource,
readonly line: string,
readonly save: PageActionData,
};
export type AttemptEnd = {
readonly hasFailedInstall: boolean,
readonly imageDigest: string | null,
readonly output: string | null,
readonly sealDigest: string | null,
readonly sealPaths: string | null,
};
export type AttemptOutcomeData = {
readonly status: BuildStatus,
readonly refusedTools: string[],
readonly imageDigest: string | null,
readonly proofDigest: string | null,
readonly sealDigest: string | null,
readonly sealPaths: string | null,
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
readonly manifest: ToolkitManifestData,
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
readonly lineSteps: FrozenEntryData[],
readonly exports: Record<string, string>,
readonly programs: AvailableProgram[],
readonly baseCommands: string[],
readonly deadline: string,
};
export type BuildWorker = {
readonly secret: string,
readonly release: string,
readonly connection: string | null,
};
export type CatalogueChange = {
readonly previous: undefined | null,
readonly review: EntryReview,
};
export type CatalogueGroupData = {
readonly label: string,
readonly toolkits: ImageToolkitData[],
};
export type CopyToolkitDialog = {
mode: ToolkitEditorMode,
editor: ToolkitEditorData,
review?: ToolkitEditorReviewData,
tool: ToolEditorData,
toolReview?: ToolReviewData,
};
export type CopyToolkitEntryData = {
readonly name: string,
readonly commands: Record<string, string>,
readonly revision?: number,
readonly preview?: string,
};
export type CreateToolkitDialog = {
mode: ToolkitEditorMode,
editor: ToolkitEditorData,
review?: ToolkitEditorReviewData,
tool: ToolEditorData,
toolReview?: ToolReviewData,
};
export type CreateToolkitEntryData = {
readonly name: string,
readonly contents: string[],
readonly tool?: NewToolData,
readonly preview?: string,
};
export type CreateToolkitImageData = {
readonly name: string,
readonly toolkits: string[],
};
export type CustomToolData = {
readonly name: string,
readonly lines: string,
readonly check: string,
readonly toolkit?: string,
};
export type DeclineImageProposalData = {
readonly reason?: string,
};
export type EditToolkitDialog = {
mode: ToolkitEditorMode,
editor: ToolkitEditorData,
review?: ToolkitEditorReviewData,
tool: ToolEditorData,
toolReview?: ToolReviewData,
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
readonly authorActorId: string | null,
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
export type ImageBuildFailureData = {
readonly provider: string,
readonly reason: string,
};
export type ImageBuildOutcome = {
readonly selectionDigest: string,
readonly provider: string,
readonly actorIds: string[],
readonly failure: ImageBuildFailureData | null,
};
export type ImageBuildWaitData = {
readonly actorId: string,
readonly selectionDigest: string,
readonly providers: string[],
readonly failure: ImageBuildFailureData | null,
};
export type ImageLinksData = {
readonly updateHref: string,
readonly buildHref: string,
readonly saveToolHref: string,
readonly testToolHref: string,
readonly contextMenu: MenuReferenceData,
};
export type ImageListFilter = 'all' | 'failed';
export type ImagePageData = {
readonly name: string,
readonly state: ReaderStateData,
readonly facts: string,
readonly usedBy: string[],
readonly toolkitKeys: string[],
readonly changes: string[],
readonly builtKeys: string[],
readonly canBuild: boolean,
readonly isBuilding: boolean,
readonly failure: string | null,
readonly retryHref: string | null,
readonly failedTool: CustomToolData | null,
readonly test: ImageTestData | null,
};
export type ImageProposalCardData = {
readonly proposal: ImageProposalData,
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
export type ImageProposalData = {
readonly title: string,
readonly lines: ProposedCodeData,
readonly checkLine: string,
readonly askedLine: string,
readonly imagesLine: string,
readonly availability: string,
readonly downloadsLine: string,
readonly reason: string,
readonly signsNote: string | null,
readonly note: string | null,
readonly approve: PageActionData | null,
readonly decline: PageActionData | null,
};
export type ImageProposalListData = {
readonly items: ImageProposalData[],
readonly moreHref: string | null,
};
export type ImageProposalStatus = 'waiting' | 'approved' | 'declined' | 'replaced';
export type ImageShowPage = {
image: ImagePageData,
imageCatalogue: CatalogueGroupData[],
imageProposals: ImageProposalListData,
imageLinks: ImageLinksData,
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
export type ImageStatus = 'not_built' | 'building' | 'ready' | 'failed';
export type ImageTestData = {
readonly toolkit: string,
readonly state: ReaderStateData,
readonly isRunning: boolean,
readonly output: string | null,
};
export type ImageToolData = {
readonly name: string,
readonly commands: string,
readonly recipe: string,
};
export type ImageToolkitData = {
readonly key: string,
readonly name: string,
readonly commands: string,
readonly tools: ImageToolData[],
readonly isCustom: boolean,
};
export type ImagesIndexPage = {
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
export type ImagesPageLayout = {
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
export type NewToolData = {
readonly step: string,
readonly commands: Record<string, string>,
readonly arguments: string[],
};
export type ProbeStatus = 'passed' | 'failed' | 'interrupted' | 'not_run';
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
export type ProgramWaitData = {
readonly toolkits: string[],
readonly driver: string,
readonly allowedByActorId: string,
};
export type ProposeImageToolData = {
readonly name: string,
readonly lines: string,
readonly check: string,
readonly reason: string,
readonly toolkit?: string,
};
export type ProposedCodeData = {
readonly code: string,
readonly added: number[],
readonly removed: number[],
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
readonly version: number | null,
};
export type SealData = {
readonly unsealedDigest: string,
readonly imageDigest: string,
readonly sealDigest: string,
readonly sealPaths: string,
};
export type SealedImage = {
readonly image: SourceImage,
readonly seal: ImageSeal,
};
export type ShippedEntry = {
readonly key: string,
readonly name: string,
readonly definition: EntryDefinitionData,
};
export type StagedFile = {
readonly source: string,
readonly destination: string,
readonly mode: string,
readonly digest: string,
};
export type StepRecipe = {
readonly dockerfile: string,
readonly reviewedFiles: StagedFile[],
readonly releaseFiles: ReleaseFile[],
};
export type StepSource = 'shipped' | 'archive' | 'base' | 'lines';
export type TarHeader = {
readonly path: string,
readonly bytes: number,
readonly type: string | null,
};
export type TargetObservation = {
readonly generation: string,
readonly target: BuildTargetData,
};
export type ToolCommandReviewData = {
readonly name: string,
readonly problem: string | null,
};
export type ToolDefinitionData = {
readonly step: EntryReferenceData,
readonly programs: Record<string, string>,
readonly arguments: string[],
readonly group: string,
};
export type ToolDialog = {
tool: ToolEditorData,
review?: ToolReviewData,
};
export type ToolEditorData = {
readonly steps: InstallStepChoiceData[],
readonly stepPrograms: Record<string, string[]>,
readonly probe: string,
readonly saveHref: string,
readonly toolsHref: string,
readonly archive: PageActionData,
};
export type ToolReviewData = {
readonly requested: string,
readonly nameProblem: string | null,
readonly commands: ToolCommandReviewData[],
readonly line: string,
readonly hasErrors: boolean,
readonly isReady: boolean,
};
export type ToolShowPage = {
reader: RecordReaderData,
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
readonly programs: ArchiveFileData[],
readonly status: ArchiveStatus,
readonly problem: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ToolkitAttemptResource = {
readonly id: string,
readonly toolkitBuildId: string,
readonly number: number,
readonly leaseHash: string | null,
readonly leaseUntil: string | null,
readonly release: string,
readonly observedTarget: string | null,
readonly steps: string[],
readonly artifactRefs: string[],
readonly imageDigest: string | null,
readonly proofDigest: string | null,
readonly status: BuildStatus,
readonly tail: string | null,
readonly droppedBytes: number,
readonly droppedLines: number,
readonly startedAt: string,
readonly endedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly workerConnection: string | null,
readonly sealDigest: string | null,
readonly sealPaths: string | null,
readonly root: ToolkitBuildResource | null,
};
export type ToolkitBuildResource = {
readonly id: string,
readonly targetDigest: string,
readonly selectionDigest: string,
readonly target: BuildTargetData,
readonly status: BuildStatus,
readonly version: number,
readonly activeAttempt: number | null,
readonly publishedAttempt: number | null,
readonly recoveries: number,
readonly queuedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly manifest: ToolkitManifestData,
readonly waitingActorIds: string[],
readonly attempts: ToolkitAttemptResource[],
readonly probes: ToolkitProbeResource[],
};
export type ToolkitCataloguePageLayout = {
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
export type ToolkitDefinitionData = {
readonly tools: EntryReferenceData[],
readonly includes: EntryReferenceData[],
readonly group: ToolkitGroup,
};
export type ToolkitDialog = {
mode: ToolkitEditorMode,
editor: ToolkitEditorData,
review?: ToolkitEditorReviewData,
tool: ToolEditorData,
toolReview?: ToolReviewData,
};
export type ToolkitEditorData = {
readonly held: string[],
readonly picks: ToolkitPickData[],
readonly saveHref: string,
readonly version: number,
readonly name: string | null,
readonly note: string | null,
};
export type ToolkitEditorMode = 'create' | 'copy' | 'edit';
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
export type ToolkitEntryReaderData = {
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
export type ToolkitEntryResource = {
readonly id: string,
readonly key: string,
readonly type: EntryType,
readonly origin: EntryOrigin,
readonly name: string,
readonly version: number,
readonly definition: EntryDefinitionData,
readonly words: string,
readonly archivedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly latestRevision: ToolkitRevisionResource | null,
readonly revisions: ToolkitRevisionResource[],
};
export type ToolkitEntryShowPage = {
reader: RecordReaderData,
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
export type ToolkitGroup = 'languages' | 'databases' | 'cloud' | 'build' | 'containers' | 'custom';
export type ToolkitImageActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ToolkitImageChoiceResource = {
readonly id: string,
readonly toolkitImageId: string,
readonly actorId: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ToolkitImageResource | null,
};
export type ToolkitImageProposalResource = {
readonly id: string,
readonly actorId: string,
readonly imageId: string,
readonly name: string,
readonly toolkitKey: string | null,
readonly lines: string,
readonly check: string,
readonly reason: string,
readonly approvedLines: string | null,
readonly digest: string,
readonly status: ImageProposalStatus,
readonly answer: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly isStored: boolean,
readonly image: ToolkitImageResource | null,
};
export type ToolkitImageResource = {
readonly id: string,
readonly programActorId: string | null,
readonly name: string,
readonly toolkits: string[],
readonly status: ImageStatus,
readonly version: number,
readonly buildPins: string[],
readonly buildDigest: string | null,
readonly livePins: string[],
readonly liveKeys: string[],
readonly liveDigest: string | null,
readonly builtAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly testDigest: string | null,
readonly testToolkit: string | null,
readonly programKey: string | null,
readonly programDriver: string | null,
readonly programAllowedBy: string | null,
readonly isProgramAwaited: boolean,
readonly choices: ToolkitImageChoiceResource[] | null,
};
export type ToolkitListFilter = 'toolkits' | 'tools' | 'local';
export type ToolkitManifestData = {
readonly chosen: EntryReferenceData[],
readonly entries: FrozenEntryData[],
readonly stepKeys: string[],
readonly digest: string,
readonly newestVersions: Record<string, number>,
};
export type ToolkitPickData = {
readonly pin: string,
readonly name: string,
readonly type: string,
readonly source: string,
readonly commands: string[],
readonly isTool: boolean,
};
export type ToolkitProbeResource = {
readonly id: string,
readonly toolkitBuildId: string,
readonly attemptNumber: number,
readonly probeKey: string,
readonly isEssential: boolean,
readonly tool: string,
readonly alias: string,
readonly expectedPath: string,
readonly resolvedPath: string | null,
readonly status: ProbeStatus,
readonly exitCode: number | null,
readonly elapsedMs: number,
readonly tail: string | null,
readonly droppedBytes: number,
readonly droppedLines: number,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ToolkitBuildResource | null,
};
export type ToolkitRevisionResource = {
readonly id: string,
readonly toolkitEntryId: string,
readonly actorId: string | null,
readonly number: number,
readonly name: string,
readonly definition: EntryDefinitionData,
readonly digest: string,
readonly reachableKeys: string[],
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ToolkitEntryResource | null,
};
export type ToolkitVersionData = {
readonly version: number,
};
export type ToolkitsIndexPage = {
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
export type ToolkitsPageLayout<TModel> = {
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
export type ToolsPage = {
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
export type ToolsPageLayout = {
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
export type UpdateToolkitEntryData = {
readonly version: number,
readonly contents: string[],
readonly name?: string,
readonly preview?: string,
};
export type UpdateToolkitImageData = {
readonly name?: string,
readonly toolkits?: string[],
};
export type UsedToolkitImage = {
readonly imageId: string,
readonly name: string,
readonly pins: string[],
readonly providerKey: string,
readonly selection: string,
};
export type VerifyToolkitArchiveData = {
readonly name: string,
readonly url: string,
readonly sha256: string,
readonly platform: string,
readonly programs: ArchiveFileData[],
};
export const archiveFileLimits = {
    "member": 500,
    "arguments": 200
}
export const copyToolkitEntryLimits = {
    "name": 120
}
export const createToolkitEntryLimits = {
    "name": 120,
    "contents": 1000
}
export const createToolkitImageLimits = {
    "name": 120,
    "toolkits": 100
}
export const customToolLimits = {
    "name": 120,
    "lines": 4000,
    "check": 200,
    "toolkit": 120
}
export const declineImageProposalLimits = {
    "reason": 300
}
export const newToolLimits = {
    "step": 120,
    "commands": 16,
    "arguments": 16
}
export const proposeImageToolLimits = {
    "name": 120,
    "lines": 4000,
    "check": 200,
    "reason": 300,
    "toolkit": 120
}
export const toolDefinitionLimits = {
    "programs": 16,
    "arguments": 16
}
export const updateToolkitEntryLimits = {
    "contents": 1000,
    "name": 120
}
export const updateToolkitImageLimits = {
    "name": 120,
    "toolkits": 100
}
export const verifyToolkitArchiveLimits = {
    "name": 120,
    "url": 2048,
    "programs": 32
}
