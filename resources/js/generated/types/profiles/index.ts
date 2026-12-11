import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateProfileData = {
readonly name: string,
readonly program: string,
readonly model: string,
readonly brief: string,
readonly isCoordinator: boolean,
};
export type ProfileResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
readonly program: string,
readonly model: string,
readonly brief: string,
};
export type ProfileShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ProfilesIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ProfilesPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateProfileData = {
readonly name?: string,
readonly program?: string,
readonly model?: string,
readonly brief?: string,
};
