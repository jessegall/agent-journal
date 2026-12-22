import { ReaderStateData, ToolType, PageActionData, CreationFormData, ListResultsData, ListFrameData, ListLandingData, ListFiltersData, DialogDraftData, BreadcrumbData, Icon, IconStatus, MenuReferenceData, RecordReaderData, PagePanelData, MenuData, ReaderFieldData, ReaderSettingData, TextBlockData, ReaderSectionData, ReaderNoticeData, ReaderOutlineData, ReaderTextPartData, ReaderSectionPartData, BadgeData } from '../core';
import { ImageRepairData, ImageBlockData, ToolkitImage, AddableToolkitsData, ToolkitManifestData } from '../toolkits';
export type AgentProfileResource = {
readonly id: string,
readonly profileId: string,
readonly actorId: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ProfileResource | null,
};
export type ArrangeToolkitSelectionData = {
readonly arrangement: string[],
};
export type CreateHiddenProfileData = {
readonly key: string,
readonly profile: CreateProfileData,
};
export type CreateProfileData = {
readonly name: string,
readonly driver: string,
readonly model: string,
readonly brief: string,
readonly effort?: string,
readonly isMainAgent: boolean,
readonly access?: ProfileAccessData,
readonly requirements?: ProfileRequirementData[],
readonly excludedInstructions?: string[],
};
export type ImageData = {
readonly profileId: string,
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
export type ImageSaveData = {
readonly number: number,
readonly title: string,
readonly savedAt: string,
readonly savedBy: string,
readonly isInUse: boolean,
readonly blocks: ImageBlockData[],
};
export type ImageStepsData = {
readonly count: number,
readonly done: number,
readonly line: string,
};
export type NamedImage = {
readonly profileId: string,
readonly profileNumber: number,
readonly name: string,
readonly href: string,
readonly version: number,
readonly image: ToolkitImage,
};
export type ProfileAccessChoicesData = {
readonly tools: ProfileChoiceData[],
readonly journalTools: ProfileChoiceData[],
readonly grants: ProfileGrantChoicesData[],
};
export type ProfileAccessData = {
readonly tools: ToolType[],
readonly journalTools: string[],
readonly folders: string[],
readonly canDispatchSubagents: boolean,
readonly canDispatchNativeSubagents: boolean,
readonly grants: Record<string, string[]>,
};
export type ProfileActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ProfileAgentData = {
readonly driver: string,
readonly model: string,
readonly effort: string,
readonly drivers: ProfileDriverData[],
};
export type ProfileAgentsPage = {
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
export type ProfileChoiceData = {
readonly value: string,
readonly label: string,
};
export type ProfileDriverData = {
readonly value: string,
readonly label: string,
readonly models: ProfileChoiceData[],
readonly efforts: ProfileChoiceData[],
};
export type ProfileGrantChoicesData = {
readonly key: string,
readonly label: string,
readonly options: ProfileChoiceData[],
};
export type ProfileImageLineData = {
readonly name: string,
readonly state: ReaderStateData,
readonly toolkitsHref: string,
};
export type ProfileListFilter = 'all' | 'main-agent';
export type ProfileListItemData = {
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
readonly section: string | null,
};
export type ProfilePageData = {
readonly top: ProfileTopData,
readonly agent: ProfileAgentData,
readonly image: ProfileImageLineData,
readonly access: ProfileAccessData,
readonly choices: ProfileAccessChoicesData,
readonly requirements: ProfileRequirementData[],
readonly isEditable: boolean,
readonly updateHref: string,
readonly deleteHref: string,
};
export type ProfilePanelPageLayout = {
reader?: RecordReaderData,
profile?: ProfilePageData,
panel?: PagePanelData,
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
export type ProfileReaderData = {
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
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
readonly badge: BadgeData | null,
};
export type ProfileRequirementData = {
readonly name: string,
readonly command: string,
};
export type ProfileResource = {
readonly id: string,
readonly actorId: string,
readonly textActorId: string | null,
readonly number: number,
readonly name: string,
readonly driver: string,
readonly model: string,
readonly brief: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isMainAgent: boolean,
readonly access: ProfileAccessData,
readonly requirements: ProfileRequirementData[],
readonly key: string | null,
readonly textDigest: string | null,
readonly effort: string,
readonly excludedInstructions: string[],
readonly agents: AgentProfileResource[] | null,
readonly toolkitSelection: ToolkitSelectionResource | null,
};
export type ProfileShowPage = {
reader?: RecordReaderData,
profile?: ProfilePageData,
panel?: PagePanelData,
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
export type ProfileShowPageLayout = {
reader?: RecordReaderData,
profile?: ProfilePageData,
panel?: PagePanelData,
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
export type ProfileToolkitsPage = {
image?: ImageData,
draft?: ImageDraftData,
addable?: AddableToolkitsData,
reader?: RecordReaderData,
profile?: ProfilePageData,
panel?: PagePanelData,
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
export type ProfileTopData = {
readonly name: string,
readonly brief: string,
readonly meta: string,
readonly agentsLabel: string,
readonly agentsHref: string,
};
export type ProfilesIndexPage = {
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
export type ProfilesPageLayout = {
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
export type SwitchProfileInstructionData = {
readonly instructionKey: string,
readonly isGiven: boolean,
};
export type ToolkitChoiceResource = {
readonly id: string,
readonly toolkitSelectionId: string,
readonly actorId: string,
readonly number: number,
readonly profileName: string,
readonly manifest: ToolkitManifestData,
readonly digest: string,
readonly restoredFrom: number | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ToolkitSelectionResource | null,
};
export type ToolkitSelectionResource = {
readonly id: string,
readonly profileId: string,
readonly draftActorId: string | null,
readonly version: number,
readonly appliedVersion: number,
readonly appliedKeys: string[],
readonly draft: ToolkitManifestData | null,
readonly draftAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly arrangement: string[],
readonly appliedDigest: string | null,
readonly choices: ToolkitChoiceResource[],
readonly latestChoice: ToolkitChoiceResource | null,
readonly profile: ProfileResource | null,
};
export type UpdateProfileData = {
readonly name?: string,
readonly driver?: string,
readonly model?: string,
readonly effort?: string,
readonly brief?: string,
readonly access?: ProfileAccessData,
readonly requirements?: ProfileRequirementData[],
readonly excludedInstructions?: string[],
};
