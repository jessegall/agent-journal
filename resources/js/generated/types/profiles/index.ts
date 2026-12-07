import { StepStatus, ScriptTemplateChoiceList, ScriptTestPanelData, ScriptKeywordData, ScriptObjectData, NamedCommand, ScriptDiagnostic, FlowGraphData } from '../scripts';
import { ListPageLayoutData, ProfilePageTargetData, ProfileSkillList, ProfileSettingsEditorData, FormData, PagePanelData } from '../core';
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
export type ProfileLanguageData = {
readonly keywords: ScriptKeywordData[],
readonly objects: ScriptObjectData[],
readonly catalogueDigest: string,
readonly events: Record<string, string[]>,
readonly hooks: Record<string, string[]>,
readonly commands: Record<string, string[]>,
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
actorType: string,
actorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ProfileRunStatus = 'running' | 'suspended' | 'final_checks' | 'returned' | 'held';
export type ProfileScriptData = {
readonly draft: ProfileDraftData,
readonly language: ProfileLanguageData,
};
export type ProfileScriptPage = {
checkForm: FormData,
editForm: FormData,
saveForm: FormData,
testForm: FormData,
saveTemplateForm: FormData,
loadTemplateForm: FormData,
texts: Record<string, string>,
editorPanels: PagePanelData[],
readonly profile: string,
readonly script?: ProfileScriptData,
readonly examples?: import("@generated/types/scripts").ScriptExample[],
readonly templates?: ScriptTemplateChoiceList,
readonly tests: ScriptTestPanelData,
title?: string | null,
};
export type ProfileShowPage = {
texts: Record<string, string>,
target: ProfilePageTargetData,
skills?: ProfileSkillList,
editor?: ProfileSettingsEditorData,
layout: ListPageLayoutData,
title?: string | null,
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
};
export type ProfilesIndexPage = {
layout: ListPageLayoutData,
title?: string | null,
};
export type ProfilesPageLayout = {
layout: ListPageLayoutData,
title?: string | null,
};
