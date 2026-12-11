import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateProjectData = {
readonly name: string,
readonly folder: string,
};
export type ProjectLinkResource = {
readonly id: string,
readonly projectId: string,
readonly status: ProjectLinkStatus,
readonly folder: string | null,
readonly remote: string | null,
};
export type ProjectLinkStatus = 'waiting' | 'linked';
export type ProjectResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
readonly folder: string,
};
export type ProjectShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ProjectsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ProjectsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateProjectData = {
readonly name?: string,
readonly folder?: string,
};
export type UpdateProjectLinkData = {
readonly code: string,
readonly folder: string,
readonly remote?: string,
};
