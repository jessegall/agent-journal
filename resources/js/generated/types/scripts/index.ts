import { PageActionData, Icon, ReaderStateData, CreationFormData, ReaderFieldData, ReaderSectionData, RecordReaderData, ListResultsData, ListFrameData, ListFiltersData, DialogDraftData } from '../core';
export type CreateScriptData = {
readonly name: string,
readonly source: string,
};
export type ScriptActionsData = {
readonly actions: PageActionData[],
};
export type ScriptCompilationData = {
readonly problems: ScriptProblemData[],
readonly flows: ScriptFlowData[],
};
export type ScriptFlowData = {
readonly trigger: string,
readonly line: number,
readonly endLine: number,
readonly steps: ScriptFlowStepData[],
};
export type ScriptFlowStepData = {
readonly keyword: string,
readonly text: string,
readonly line: number,
readonly yes: ScriptFlowStepData[],
readonly no: ScriptFlowStepData[],
};
export type ScriptListItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string,
readonly icon: Icon,
readonly mark: string | null,
readonly markLabel: string | null,
readonly hasActions: boolean,
};
export type ScriptProblemData = {
readonly line: number,
readonly message: string,
};
export type ScriptReaderData = {
readonly title: string,
readonly meta?: string,
readonly subtitle?: string,
readonly state?: ReaderStateData,
readonly primaryActions: PageActionData[],
readonly secondaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly fields: ReaderFieldData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly sections: ReaderSectionData[],
};
export type ScriptResource = {
readonly id: string,
readonly actorId: string,
readonly name: string,
readonly source: string,
readonly workingCopy: string | null,
};
export type ScriptRevisionResource = {
readonly id: string,
readonly scriptId: string,
readonly number: number,
readonly source: string,
};
export type ScriptShowPage = {
reader?: RecordReaderData,
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
compilation?: ScriptCompilationData,
revisionNumber?: number,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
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
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ScriptsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: PageActionData[],
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type UpdateScriptData = {
readonly name?: string,
readonly source?: string,
readonly workingCopy?: string,
};
