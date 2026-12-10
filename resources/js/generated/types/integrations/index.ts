import { RepositoryPageData } from '../connections';
import { ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CredentialServiceOperation = 'seal' | 'erase' | 'repositories' | 'verify-repository' | 'advertisement' | 'upload-pack';
export type CredentialServiceRefusal = 'token_refused' | 'token_unanswered' | 'unreadable';
export type CredentialSource = 'pasted-token' | 'device-login' | 'cli-handover';
export type DeviceLoginCode = {
readonly attemptId: string,
readonly userCode: string,
readonly verificationAddress: string,
readonly waitSeconds: number,
};
export type DeviceLoginStatus = {
readonly isConnected: boolean,
readonly waitSeconds: number,
readonly error: string | null,
};
export type GitBodyEncoding = '' | 'gzip';
export type GitRead = 'info/refs' | 'git-upload-pack';
export type GithubCloneOutputData = {
readonly lines: string[],
};
export type GithubConnectionData = {
readonly login: string,
readonly source: string,
};
export type GithubHandoverResource = {
readonly id: string,
readonly status: GithubHandoverStatus,
readonly expiresAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
actorType: string,
actorId: string,
};
export type GithubHandoverStatus = 'waiting' | 'handed-over';
export type GithubImportResource = {
readonly id: string,
readonly repositoryId: string,
readonly fullName: string,
readonly exportId: string,
readonly status: GithubImportStatus,
readonly failure: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly progressPercent: number | null,
readonly progressReceived: string | null,
readonly failureOutput: GithubCloneOutputData | null,
};
export type GithubImportStatus = 'waiting' | 'cloning' | 'cloned' | 'failed' | 'cancelled';
export type IntegrationAccountResource = {
readonly id: string,
readonly provider: IntegrationProvider,
readonly remoteId: string,
readonly login: string,
readonly source: CredentialSource,
readonly authorizationEpoch: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
actorType: string,
actorId: string,
};
export type IntegrationProvider = 'github';
export type IntegrationsPage = {
readonly github: GithubConnectionData | null,
readonly repositories?: RepositoryPageData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
