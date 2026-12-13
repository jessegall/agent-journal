import { PageActionData, CreationFormData, RecordReaderData, PagePanelData, ListResultsData, ListFrameData, ListFiltersData, RecordActionsData, FolderListingData, FolderMatchesData, DialogDraftData, Icon, ReaderStateData, ReaderFieldData, ReaderSectionData } from '../core';
export type CreateScriptData = {
readonly name: string,
readonly source: string,
};
export type CreateScriptTestRunData = {
readonly cases: ScriptTestCaseData[],
};
export type ScriptActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type ScriptCompilationData = {
readonly problems: ScriptProblemData[],
readonly flows: ScriptFlowData[],
};
export type ScriptCompilationPage = {
reader?: RecordReaderData,
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
compilation?: ScriptCompilationData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ScriptFlowData = {
readonly trigger: string,
readonly line: number,
readonly endLine: number,
readonly steps: ScriptFlowStepData[],
};
export type ScriptFlowPage = {
reader?: RecordReaderData,
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
compilation?: ScriptCompilationData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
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
readonly actions: PageActionData[],
};
export type ScriptPanelPageLayout = {
reader?: RecordReaderData,
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
compilation?: ScriptCompilationData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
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
export type ScriptReadingData = {
readonly id: string,
readonly name: string,
readonly source: string,
readonly workingCopy: string,
readonly problems: ScriptProblemData[],
readonly language: string,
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
export type ScriptTestCaseData = {
readonly trigger: string,
readonly situation: string,
readonly expected: ScriptTestOutcome,
readonly expectedText: string,
readonly tool?: string,
readonly command?: string,
readonly prompt?: string,
readonly closingWords?: string,
readonly isAfterRefusedStop: boolean,
};
export type ScriptTestItemData = {
readonly trigger: string,
readonly situation: string,
readonly hasPassed: boolean,
readonly resultLabel: string,
readonly given: string,
readonly expected: string,
readonly commands: string,
readonly lines: number[],
};
export type ScriptTestOutcome = 'nothing' | 'output' | 'refusal';
export type ScriptTestPage = {
test?: ScriptTestPanelData | null,
reader?: RecordReaderData,
vocabulary?: ScriptVocabularyData,
script?: ScriptResource,
compilation?: ScriptCompilationData,
panel?: PagePanelData,
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ScriptTestPanelData = {
repeatLabel: string,
note: string,
readonly runId: string,
readonly title: string,
readonly line: string,
readonly passedLabel: string,
readonly failedLabel: string,
readonly runs: ScriptTestRunOptionData[],
readonly items: ScriptTestItemData[],
readonly repeatHref: string,
};
export type ScriptTestResultData = {
readonly case: ScriptTestCaseData,
readonly outcome: ScriptTestOutcome,
readonly hasPassed: boolean,
readonly outputs: string[],
readonly commands: string[],
readonly lines: number[],
};
export type ScriptTestRunOptionData = {
readonly value: string,
readonly label: string,
};
export type ScriptTestRunResource = {
passed: number,
readonly id: string,
readonly scriptId: string,
readonly number: number,
readonly results: ScriptTestResultData[],
};
export type ScriptVocabularyData = {
readonly keywords: string[],
readonly hooks: string[],
};
export type ScriptsIndexPage = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type ScriptsPageLayout = {
results?: ListResultsData,
frame?: ListFrameData,
filters?: ListFiltersData,
recordActions?: RecordActionsData,
folderListing?: FolderListingData,
folderMatches?: FolderMatchesData,
dialogDraft?: DialogDraftData | null,
selectedKey: string | null,
};
export type UpdateScriptData = {
readonly name?: string,
readonly source?: string,
readonly workingCopy?: string,
};
