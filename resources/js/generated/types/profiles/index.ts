import { ToolType, PageActionData, CreationFormData, Icon, ReaderStateData, ReaderFieldData, ReaderSectionData, RecordReaderData, ListResultsData, ListFrameData, ListFiltersData, RecordActionsData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
export type AgentProfileResource = {
readonly id: string,
readonly profileId: string,
readonly actorId: string,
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
readonly hasActions: boolean,
readonly actions: PageActionData[],
};
export type ProfileReaderData = {
readonly title: string,
readonly meta?: string,
readonly subtitle?: string,
readonly state?: ReaderStateData,
readonly primaryActions: PageActionData[],
readonly secondaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly fields: ReaderFieldData[],
readonly body?: string,
readonly bodyHtml?: string,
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
export type ProfileShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ProfilesIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ProfilesPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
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
