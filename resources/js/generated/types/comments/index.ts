import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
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
selectedKey: string | null,
};
export type CommentsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type CommentsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type CreateCommentData = {
readonly text: string,
readonly record: string,
readonly answersCommentId: string | null,
};
export type UpdateCommentData = {
readonly text?: string,
readonly record?: string,
};
