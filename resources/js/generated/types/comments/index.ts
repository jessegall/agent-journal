import { RecordCard, TextSections, TextExcerpt, TextAnchor } from '../core';
export type CommentAnchorResource = {
readonly id: string,
readonly commentId: string,
readonly versionLabel: string,
readonly anchorType: string,
readonly sectionNumber: number | null,
readonly firstLine: number,
readonly lastLine: number,
readonly quote: string | null,
readonly startOffset: number | null,
readonly endOffset: number | null,
};
export type CommentDetails = {
readonly id: string,
readonly authorType: string,
readonly authorId: string,
readonly authorLabel: string,
readonly createdAt: string,
readonly body: string,
readonly bodyHtml: string,
};
export type CommentList = {
readonly items: (RecordCommentView| TextCommentView)[],
readonly nextAfter: string | null,
};
export type CommentResource = {
readonly id: string,
readonly targetType: string,
readonly targetId: string,
readonly authorType: string,
readonly authorId: string,
readonly body: string,
readonly submissionKey: string,
readonly createdAt: string,
};
export type CommentType = 'record' | 'text';
export type RecordCommentLocation = {
type: 'record',
readonly target: RecordCard,
};
export type RecordCommentView = {
type: 'record',
readonly target: RecordCard,
readonly comment: CommentDetails,
};
export type RecordCommentsSectionData = {
readonly comments: CommentList,
readonly target: string,
readonly reads?: RecordReadsData,
readonly version?: string,
};
export type RecordReadsData = {
readonly commentLocation?: RecordCommentLocation | TextCommentLocation,
readonly textSections?: TextSections,
readonly textPiece?: TextExcerpt,
};
export type TextCommentLocation = {
type: 'text',
readonly target: RecordCard,
readonly anchor: TextAnchor,
readonly piece: TextExcerpt,
};
export type TextCommentView = {
type: 'text',
readonly target: RecordCard,
readonly comment: CommentDetails,
readonly anchor: TextAnchor,
};
