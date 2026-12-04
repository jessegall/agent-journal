import { ProfileStepData, NamedCommand } from '../core';
import { ScriptDiagnostic } from '../accounts';
export type DiagnosticCode = 'unknown_keyword' | 'invalid_form' | 'unknown_trigger' | 'unclosed_block' | 'unexpected_end' | 'unknown_object' | 'unknown_member' | 'non_boolean_member' | 'type_mismatch' | 'unknown_command' | 'unavailable_definition' | 'duplicate_handler' | 'statement_limit' | 'nesting_limit' | 'command_not_allowed' | 'invalid_command' | 'execution_budget';
export type FlowEdgeData = {
readonly from: string,
readonly to: string,
readonly port: string,
};
export type FlowGraphData = {
readonly nodes: FlowNodeData[],
readonly edges: FlowEdgeData[],
readonly mermaid: string,
};
export type FlowNodeData = {
readonly id: string,
readonly label: string,
readonly type: FlowNodeType,
readonly line: number | null,
readonly rank: number,
readonly order: number,
};
export type FlowNodeType = 'trigger' | 'instruction' | 'policy' | 'terminal';
export type KeywordCategory = 'structure' | 'trigger' | 'operator' | 'statement';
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
export type ProfileRunStatus = 'running' | 'suspended' | 'final_checks' | 'returned' | 'held';
export type ProfileScriptData = {
readonly draft: ProfileDraftData,
readonly language: ProfileLanguageData,
};
export type ScriptEffect = 'script.run-evidence';
export type ScriptKeywordData = {
readonly token: string,
readonly category: string,
readonly form: string,
readonly documentation: string,
readonly ports: string[],
readonly isAvailable: boolean,
};
export type ScriptObjectData = {
readonly key: string,
readonly members: Record<string, string>,
readonly isAvailable: boolean,
};
export type StepStatus = 'completed' | 'failed' | 'pending' | 'uncertain';
export type SyntaxForm = 'handler' | 'else_block' | 'end_block' | 'trigger' | 'negation' | 'command_key' | 'expression' | 'text' | 'block' | 'dispatch';
