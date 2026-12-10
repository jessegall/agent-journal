import { ModelTier, ReaderAction, ProfileResource, SkillAccess, ListResultsData, ListFrameData, ListFiltersData, FormData, PagePanelData, PolicyGrant, ProfileRuleGroupResult, SkillItem, ProfileDriverDefaultSet } from '../core';
import { StepStatus, SavedTemplatesData, ScriptTestSummaryData, ScriptKeywordData, ScriptObjectData, NamedCommand, ScriptDiagnostic, FlowGraphData } from '../scripts';
export type GivenSkill = {
readonly skill: SkillItem,
readonly access: SkillAccess,
};
export type ProfileChangeType = 'added' | 'changed' | 'unchanged';
export type ProfileDraftData = {
readonly profile: string,
readonly revision: number,
readonly source: string,
readonly commands: NamedCommand[],
readonly diagnostics: ScriptDiagnostic[],
readonly graphDigest: string | null,
readonly catalogueDigest: string,
readonly flowchart: FlowGraphData | null,
readonly workingVersion: number,
};
export type ProfileDraftEditResource = {
readonly id: string,
readonly draftId: string,
readonly version: number,
readonly byteStart: number,
readonly before: string,
readonly after: string,
readonly draft?: ProfileDraftResource,
};
export type ProfileDraftResource = {
readonly id: string,
readonly profileKey: string,
readonly revision: number,
readonly workingVersion: number,
readonly currentRevisionId: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly settingsVersion: number,
readonly baseActiveRevision: number | null,
readonly settingsDraft: ProfileSettingsData | null,
readonly currentRevision?: ProfileDraftRevisionResource,
readonly edits: ProfileDraftEditResource[],
readonly revisions: ProfileDraftRevisionResource[],
};
export type ProfileDraftRevisionResource = {
readonly id: string,
readonly profileKey: string,
readonly revision: number,
readonly createdAt: string,
readonly profile?: ProfileDraftResource,
authorType: string,
authorId: string,
};
export type ProfileDriverChoice = {
readonly key: string,
readonly label: string,
readonly models: string[],
readonly efforts: string[],
};
export type ProfileDriverPreference = {
readonly driver: string | null,
};
export type ProfileLanguageData = {
readonly keywords: ScriptKeywordData[],
readonly objects: ScriptObjectData[],
readonly catalogueDigest: string,
readonly events: Record<string, string[]>,
readonly hooks: Record<string, string[]>,
readonly commands: Record<string, string[]>,
};
export type ProfilePageTargetData = {
readonly key: string,
readonly label: string,
readonly description: string,
readonly isRetired: boolean,
readonly type: string | null,
readonly tier: string | null,
readonly tierDescription: string | null,
readonly preferredDriver: string | null,
readonly rules?: ProfileRuleGroupResult,
readonly script: string | null,
};
export type ProfileRevisionResource = {
readonly id: string,
readonly profileId: string,
readonly revision: number,
readonly instructions: string | null,
readonly preferredTier: ModelTier,
readonly messageWork: ReaderAction | null,
readonly createdAt: string,
readonly label: string | null,
readonly description: string | null,
readonly profile?: ProfileResource,
authorType: string,
authorId: string,
};
export type ProfileRevisionRetirementResource = {
readonly profileKey: string,
readonly profileRevision: number,
readonly retiredAt: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ProfileRunData = {
readonly id: string,
readonly profile: string,
readonly revision: number,
readonly status: ProfileRunStatus,
readonly line: number,
readonly message: string | null,
readonly steps: ProfileStepData[],
};
export type ProfileRunResource = {
readonly work: string,
readonly profileKey: string,
readonly profileRevision: number,
readonly triggerReference: string,
readonly status: ProfileRunStatus,
readonly cursor: number,
readonly generation: number | null,
readonly unchangedReturns: number,
readonly message: string | null,
readonly sequence: number,
readonly results: ProfileStepResultResource[],
actorType: string,
actorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ProfileRunStatus = 'running' | 'suspended' | 'final_checks' | 'returned' | 'held';
export type ProfileScriptData = {
readonly draft: ProfileDraftData,
};
export type ProfileScriptPage = {
validationForm: FormData,
editForm: FormData,
saveForm: FormData,
testForm: FormData,
saveTemplateForm: FormData,
loadTemplateForm: FormData,
texts: Record<string, string>,
language: ProfileLanguageData,
editorPanels: PagePanelData[],
readonly profile: string,
readonly script?: ProfileScriptData,
readonly examples?: import("@generated/types/scripts").ScriptExample[],
readonly savedTemplates?: SavedTemplatesData,
readonly templateExamples?: import("@generated/types/scripts").ScriptTemplateChoice[],
readonly latestTest: ScriptTestSummaryData | null,
readonly testRuns?: import("@generated/types/scripts").ScriptTestRunData[],
readonly testInputs?: Record<string, Record<string, string>>,
readonly playSetup?: Record<string, string[]>,
title?: string | null,
};
export type ProfileSettingsData = {
readonly label: string,
readonly description: string,
readonly defaults: ProfileDriverDefaultSet,
readonly grants: PolicyGrant[],
readonly skills: ProfileSkillChange[],
readonly preferredTier: ModelTier | null,
readonly preferredDriver: ProfileDriverPreference | null,
};
export type ProfileSettingsEditorData = {
readonly settingsVersion: number,
readonly activeRevision: number,
readonly baseActiveRevision: number | null,
readonly settings: ProfileSettingsData,
readonly drivers: ProfileDriverChoice[],
readonly grantChoices: PolicyGrant[],
readonly save: FormData,
readonly apply: FormData,
readonly scriptAddress: string,
readonly activeSettings: ProfileSettingsData,
readonly isBuiltIn: boolean,
readonly tiers: Record<string, string>,
};
export type ProfileShowPage = {
texts: Record<string, string>,
target: ProfilePageTargetData,
skills?: ProfileSkillList,
editor?: ProfileSettingsEditorData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ProfileSkillChange = {
readonly skill: string,
readonly expected: SkillAccess,
readonly access: SkillAccess,
};
export type ProfileSkillList = {
readonly given: GivenSkill[],
readonly addable: SkillItem[],
};
export type ProfileSkillResource = {
readonly profileId: string,
readonly skillKey: string,
readonly access: SkillAccess,
readonly profile?: ProfileResource,
actorType: string,
actorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ProfileStepData = {
readonly step: string,
readonly status: StepStatus,
readonly port: string | null,
readonly evidence: string | null,
};
export type ProfileStepResultResource = {
readonly id: string,
readonly profileRunId: string,
readonly stepReference: string,
readonly status: StepStatus,
readonly port: string | null,
readonly evidence: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly profileRun?: ProfileRunResource,
};
export type ProfilesIndexPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ProfilesPageLayout = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
