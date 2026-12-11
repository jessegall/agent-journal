import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateIntegrationAccountData = {
readonly provider: IntegrationProvider,
};
export type CreateRepositoryImportData = {
readonly repository: string,
};
export type GithubIdentity = {
readonly remoteId: string,
readonly login: string,
};
export type IntegrationAccountResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly provider: IntegrationProvider,
readonly status: IntegrationAccountStatus,
readonly login: string | null,
readonly remoteId: string | null,
readonly connectCommand: string | null,
};
export type IntegrationAccountStatus = 'waiting' | 'connected';
export type IntegrationProvider = 'github';
export type IntegrationShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type IntegrationsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type IntegrationsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type RepositoryImportResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly accountId: string,
readonly repository: string,
readonly folder: string,
readonly status: RepositoryImportStatus,
readonly projectId: string | null,
};
export type RepositoryImportStatus = 'waiting' | 'cloned' | 'failed';
export type UpdateIntegrationAccountData = {
readonly code: string,
readonly token: string,
};
export type UpdateRepositoryImportData = {
readonly status: RepositoryImportStatus,
readonly projectId?: string,
};
