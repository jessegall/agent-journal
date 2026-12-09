import { RecordCard, TextExcerpt, TextSectionPage } from '../core';
export type CommentAnchorResource = {
versionLabel: string,
sectionNumber: number | null,
firstLine: number,
lastLine: number,
quote: string | null,
startOffset: number | null,
endOffset: number | null,
anchorType: string,
readonly id: string,
readonly commentId: string,
readonly comment?: CommentResource,
};
export type CommentDetail = {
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
readonly after: string | null,
readonly nextAfter: string | null,
};
export type CommentResource = {
readonly id: string,
readonly targetType: string,
readonly targetId: string,
readonly body: string,
readonly submissionKey: string,
readonly createdAt: string,
readonly anchor?: CommentAnchorResource,
authorType: string,
authorId: string,
};
export type CommentType = 'record' | 'text';
export type RecordCommentLocation = {
type: 'record',
readonly target: RecordCard,
};
export type RecordCommentView = {
type: 'record',
readonly target: RecordCard,
readonly comment: CommentDetail,
};
export type RecordCommentsSectionData = {
readonly target: string,
readonly reads?: RecordViewsData,
readonly version?: string,
};
export type RecordViewsData = {
readonly commentLocation?: RecordCommentLocation | TextCommentLocation,
readonly textSections?: TextSectionPage,
readonly textPiece?: TextExcerpt,
};
export type TextAnchor = {
readonly versionId: string,
readonly versionLabel: string,
readonly type: TextAnchorType,
readonly sectionNumber: number | null,
readonly firstLine: number,
readonly lastLine: number,
readonly quote: string | null,
readonly startOffset: number | null,
readonly endOffset: number | null,
};
export type TextAnchorType = 'section' | 'lines' | 'quote';
export type TextCommentLocation = {
type: 'text',
readonly target: RecordCard,
readonly anchor: TextAnchor,
readonly piece: TextExcerpt,
};
export type TextCommentView = {
type: 'text',
readonly target: RecordCard,
readonly comment: CommentDetail,
readonly anchor: TextAnchor,
};
