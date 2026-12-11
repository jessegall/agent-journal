import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateSkillData = {
readonly name: string,
readonly description: string,
readonly body: string,
readonly isRequired: boolean,
};
export type SkillReaderResource = {
readonly id: string,
readonly skillId: string,
readonly actorId: string,
};
export type SkillResource = {
readonly id: string,
readonly actorId: string,
readonly number: number,
readonly name: string,
readonly description: string,
readonly body: string,
readonly isRequired: boolean,
};
export type SkillShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type SkillsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type SkillsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateSkillData = {
readonly name?: string,
readonly description?: string,
readonly body?: string,
readonly isRequired?: boolean,
};
