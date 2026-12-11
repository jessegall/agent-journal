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
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
selectedKey: string | null,
};
export type ScriptVocabularyData = {
readonly keywords: string[],
readonly hooks: string[],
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
