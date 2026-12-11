import { RecordReaderData, ListResultsData, ListFrameData, ListFiltersData } from '../core';
export type CreateScriptData = {
readonly name: string,
readonly source: string,
};
export type ScriptResource = {
readonly id: string,
readonly actorId: string,
readonly name: string,
readonly source: string,
};
export type ScriptShowPage = {
reader?: RecordReaderData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ScriptsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ScriptsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type UpdateScriptData = {
readonly name?: string,
readonly source?: string,
};
