import { ToolType, PageActionData, CreationFormData, Icon, RecordReaderData, PublicationReviewData, InstructionPreviewData, PagePanelData, ListResultsData, ListFrameData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, ReaderStateData, MenuData, ReaderFieldData, TextBlockData, ReaderSectionData, ListPageItemData } from '../core';
export type AgentProfileResource = {
readonly id: string,
readonly profileId: string,
readonly actorId: string,
};
export type CreateHiddenProfile = {
readonly key: string,
readonly profile: CreateProfileData,
};
export type CreateProfileData = {
readonly name: string,
readonly program: string,
readonly model: string,
readonly brief: string,
readonly effort?: string,
readonly isMainAgent: boolean,
readonly access?: ProfileAccessData,
readonly requirements?: ProfileRequirementData[],
};
export type ProfileAccessData = {
readonly tools: ToolType[],
readonly journalTools: string[],
readonly folders: string[],
};
export type ProfileActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ProfileListItemData = {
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
export type ProfilePanelPageLayout = {
reader?: RecordReaderData,
review?: PublicationReviewData,
preview?: InstructionPreviewData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type ProfileReaderData = {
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
export type ProfileRequirementData = {
readonly name: string,
readonly command: string,
};
export type ProfileResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
readonly program: string,
readonly model: string,
readonly effort: string,
readonly brief: string,
readonly access: ProfileAccessData,
readonly requirements: ProfileRequirementData[],
};
export type ProfileScriptsPage = {
scripts?: ProfileScriptsPanelData,
reader?: RecordReaderData,
review?: PublicationReviewData,
preview?: InstructionPreviewData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type ProfileScriptsPanelData = {
readonly title: string,
readonly emptyLine: string,
readonly items: ListPageItemData[],
readonly canCreate: boolean,
readonly createHref: string,
readonly binding: string,
readonly nameLabel: string,
readonly sourceLabel: string,
readonly createLabel: string,
};
export type ProfileShowPage = {
reader?: RecordReaderData,
review?: PublicationReviewData,
preview?: InstructionPreviewData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type ProfileShowPageLayout = {
reader?: RecordReaderData,
review?: PublicationReviewData,
preview?: InstructionPreviewData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type ProfilesIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type ProfilesPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type UpdateProfileData = {
readonly name?: string,
readonly program?: string,
readonly model?: string,
readonly effort?: string,
readonly brief?: string,
readonly access?: ProfileAccessData,
readonly requirements?: ProfileRequirementData[],
readonly excludedInstructions?: string[],
};
