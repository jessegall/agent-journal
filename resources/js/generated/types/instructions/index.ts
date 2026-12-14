import { RecordReaderData, PublicationReviewData, InstructionPreviewData, ListResultsData, ListFrameData, ListFiltersData, FolderListingData, FolderMatchesData, DialogDraftData, PageActionData, ReaderStateData, MenuData, ReaderFieldData, TextBlockData, ReaderSectionData, CreationFormData, Icon } from '../core';
export type CreateUserInstructionData = {
readonly name: string,
readonly body: string,
readonly isEnabled: boolean,
};
export type InstructionShowPage = {
reader?: RecordReaderData,
review?: PublicationReviewData,
preview?: InstructionPreviewData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type InstructionsIndexPage = {
reader?: RecordReaderData,
review?: PublicationReviewData,
preview?: InstructionPreviewData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type InstructionsPageLayout = {
review?: PublicationReviewData,
preview?: InstructionPreviewData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
pendingAction?: PageActionData | null,
selectedKey: string | null,
};
export type ShippedInstructionsReaderData = {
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
export type UpdateUserInstructionData = {
readonly name?: string,
readonly body?: string,
readonly isEnabled?: boolean,
};
export type UserInstructionActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type UserInstructionListItemData = {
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
export type UserInstructionReaderData = {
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
export type UserInstructionResource = {
readonly id: string,
readonly name: string,
readonly body: string,
readonly isEnabled: boolean,
};
