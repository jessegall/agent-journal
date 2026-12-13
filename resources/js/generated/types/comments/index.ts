import { PageActionData, CreationFormData, Icon, ReaderStateData, ReaderFieldData, ReaderSectionData, RecordReaderData, ListResultsData, ListFrameData, ListFiltersData, RecordActionsData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
export type CommentActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type CommentListItemData = {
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
export type CommentReaderData = {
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
export type CommentResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly text: string,
readonly record: string,
};
export type CommentShowPage = {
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
export type CommentsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type CommentsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type CreateCommentData = {
readonly text: string,
readonly record: string,
};
export type UpdateCommentData = {
readonly text?: string,
readonly record?: string,
};
