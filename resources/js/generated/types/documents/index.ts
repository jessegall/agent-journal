import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateDocumentData = {
readonly title: string,
readonly abstract: string,
readonly body: string,
};
export type DocumentAction = 'edit' | 'settle' | 'reopen';
export type DocumentResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly title: string,
readonly abstract: string,
readonly body: string,
readonly status: DocumentStatus,
};
export type DocumentRevisionResource = {
readonly id: string,
readonly documentId: string,
readonly number: number,
readonly actorId: string,
};
export type DocumentShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type DocumentStatus = 'open' | 'settled';
export type DocumentsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type DocumentsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateDocumentData = {
readonly title?: string,
readonly abstract?: string,
readonly body?: string,
readonly status?: DocumentStatus,
};
