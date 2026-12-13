import { PageActionData, CreationFormData, Icon, ReaderStateData, RecordCardStatus, PageComponentData, ReaderFieldData, ReaderSectionData, RecordReaderData, ListResultsData, ListFrameData, ListFiltersData, RecordActionsData, FolderListingData, FolderMatchesData, DialogDraftData } from '../core';
export type AnswerQuestionData = {
readonly answer: string,
};
export type CreateQuestionData = {
readonly title: string,
readonly context: string,
};
export type QuestionActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type QuestionCardData = {
readonly context: string,
readonly answer: string | null,
readonly answerUrl: string,
readonly label: string,
readonly title: string,
readonly icon: Icon,
readonly badge: ReaderStateData,
readonly status: RecordCardStatus,
readonly href: string,
readonly body?: PageComponentData,
};
export type QuestionListItemData = {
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
export type QuestionReaderData = {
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
export type QuestionResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly context: string,
readonly answer: string | null,
readonly status: QuestionStatus,
};
export type QuestionShowPage = {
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
export type QuestionStatus = 'open' | 'answered' | 'withdrawn';
export type QuestionsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type QuestionsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type UpdateQuestionData = {
readonly title?: string,
readonly context?: string,
readonly status?: QuestionStatus,
};
