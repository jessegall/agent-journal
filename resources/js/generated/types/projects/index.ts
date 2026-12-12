import { SetupHeaderData, SetupStepLayoutData, RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type ConnectProjectSetupPage = {
skipLabel: string,
skipHref: string,
localHref: string,
githubHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type CreateProjectData = {
readonly name: string,
readonly folder: string,
};
export type FolderListingData = {
readonly path: string,
readonly folders: string[],
readonly failure: string | null,
};
export type FolderMatchesData = {
readonly words: string,
readonly folders: string[],
readonly label: string,
readonly noMatchText: string,
readonly failure: string | null,
};
export type FolderSetupPage = {
skipLabel: string,
bridgeNote: string,
pickerTitle: string,
searchLabel: string,
loadingText: string,
emptyText: string,
noChosenText: string,
selectLabel: string,
cancelLabel: string,
tryAgainLabel: string,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
isBridgeOn: boolean,
homeFolder: string,
rootLabel: string,
connectHref: string,
commandHref: string,
backHref: string,
skipHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type LocalProjectSetupPage = {
steps?: string[],
commandLine: string,
showLabel: string,
copyLabel: string,
copiedLabel: string,
waitingLabel: string,
bridgeNote: string,
skipLabel: string,
expiresLabel: string,
command: string,
expiresAt: string,
isLinked?: boolean,
nextHref: string,
backHref: string,
skipHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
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
export type ProjectsConnectedSetupPage = {
anotherLabel: string,
skipLabel: string,
projectNames?: string[],
anotherHref: string,
nextHref: string,
skipHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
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
export type ReadySetupPage = {
nextHref: string,
header?: SetupHeaderData,
layout?: SetupStepLayoutData,
};
export type SetupProjectData = {
readonly projectId: string,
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
