import { AgentResource, InboxResource, WorkspaceMode, ActivityEntryResource, AgentFocusResource, InboxMemberResource, MessageResource, AgentSessionResource, AgentRestartResource, ProjectResource, AgentProjectResource, ProjectWorktreeResource, AgentRunningToolResource, SkillReadEntryResource, AgentStartChoiceResource, AgentStopResource, AgentToolCallResource, PendingAgentMessageResource, ListResultsData, ListFrameData, ListFiltersData, FormData, ShellAccess } from '../core';
export type CommandFolder = 'workspace';
export type ComparisonOperator = '==' | '!=';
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
export type LogicOperator = 'AND' | 'OR' | 'NOT';
export type NamedCommand = {
readonly key: string,
readonly executable: string,
readonly arguments: string[],
readonly folder: CommandFolder,
readonly effects: ShellAccess[],
readonly timeoutSeconds: number,
type: ScriptOperandType,
};
export type SavedTemplatesData = {
readonly search: string,
readonly saved: { data: ScriptTemplateChoice[]; meta: { current_page: number; prev_page_url: string | null; next_page_url: string | null }; links: unknown[] },
};
export type ScriptDiagnostic = {
readonly code: string,
readonly message: string,
readonly line: number,
readonly column: number,
readonly length: number,
readonly expectedForm: string,
};
export type ScriptEditorBindingResource = {
readonly id: string,
readonly sourceKey: string,
readonly ownerId: string,
readonly actorType: string,
readonly actorId: string,
readonly chatId: string,
readonly generation: number,
readonly dueAt: string,
readonly stoppedAt: string | null,
readonly removedAt: string | null,
readonly saveVersion: number | null,
readonly saveMessageId: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly agent?: AgentResource,
readonly chat?: InboxResource,
readonly editor?: ScriptEditorResource,
};
export type ScriptEditorResource = {
readonly name: string,
readonly projectId: string | null,
readonly profileKey: string | null,
readonly workspaceMode: WorkspaceMode | null,
readonly workspaceRevision: number,
readonly projectRevision: number,
readonly retiredAt: string | null,
readonly runtimeGeneration: number,
readonly activityEntries: ActivityEntryResource[],
readonly children: AgentResource[],
readonly defaultInbox?: InboxResource,
readonly focus?: AgentFocusResource,
readonly inboxMemberships: InboxMemberResource[],
readonly inboxMessages: MessageResource[],
readonly latestSession?: AgentSessionResource,
readonly liveSession?: AgentSessionResource,
readonly openRestart?: AgentRestartResource,
readonly parentAgent?: AgentResource,
readonly project?: ProjectResource,
readonly projectRecords: AgentProjectResource[],
readonly projectWorktrees: ProjectWorktreeResource[],
readonly restarts: AgentRestartResource[],
readonly runningSessions: AgentSessionResource[],
readonly runningTool?: AgentRunningToolResource,
readonly skillReads: SkillReadEntryResource[],
readonly startChoice?: AgentStartChoiceResource,
readonly stops: AgentStopResource[],
readonly toolCalls: AgentToolCallResource[],
readonly waitingMessages: PendingAgentMessageResource[],
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ScriptEffect = 'script.run-evidence';
export type ScriptEffectType = 'guidance' | 'command' | 'message';
export type ScriptExample = {
readonly key: string,
readonly group: string,
readonly level: string,
readonly title: string,
readonly source: string,
readonly scenario: ScriptScenario,
};
export type ScriptExampleShowPage = {
target: ScriptTemplatePageTargetData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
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
export type ScriptOperandType = 'command' | 'condition' | 'logic' | 'dispatch' | 'text';
export type ScriptRunData = {
readonly id: string,
readonly profile: string,
readonly revision: number,
readonly status: ScriptRunStatus,
readonly line: number,
readonly message: string | null,
readonly steps: ScriptStepData[],
};
export type ScriptRunResource = {
readonly work: string,
readonly profileKey: string,
readonly profileRevision: number,
readonly triggerReference: string,
readonly status: ScriptRunStatus,
readonly cursor: number,
readonly generation: number | null,
readonly unchangedReturns: number,
readonly message: string | null,
readonly sequence: number,
readonly results: ScriptStepResource[],
actorType: string,
actorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ScriptRunStatus = 'running' | 'suspended' | 'final_checks' | 'returned' | 'held';
export type ScriptScenario = {
readonly protocol: string,
readonly steps: ScriptScenarioStep[],
readonly example: string | null,
};
export type ScriptScenarioResponse = {
readonly name: string,
readonly isSuccessful: boolean,
};
export type ScriptScenarioStep = {
readonly trigger: string,
readonly payload: string,
readonly expectedCommands: string[],
readonly expectedExit: number,
readonly reads: ScriptScenarioResponse[],
readonly commandResults: ScriptScenarioResponse[],
readonly expectsRefusal: boolean,
readonly expectsOutcome: boolean,
};
export type ScriptSource = {
readonly text: string,
readonly commands: NamedCommand[],
};
export type ScriptStageEffect = {
readonly type: ScriptEffectType,
readonly text: string,
readonly inbox: string | null,
};
export type ScriptStepData = {
readonly step: string,
readonly status: StepStatus,
readonly port: string | null,
readonly evidence: string | null,
};
export type ScriptStepResource = {
readonly id: string,
readonly scriptRunId: string,
readonly stepReference: string,
readonly status: StepStatus,
readonly port: string | null,
readonly evidence: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly scriptRun?: ScriptRunResource,
};
export type ScriptTemplateChoice = {
readonly key: string,
readonly name: string,
readonly description: string,
};
export type ScriptTemplatePageTargetData = {
readonly key: string,
readonly template: ScriptTemplateChoice | ScriptTemplateResource,
readonly source: string,
readonly rename?: FormData,
readonly remove?: FormData,
};
export type ScriptTemplateResource = {
readonly id: string,
readonly name: string,
readonly description: string,
};
export type ScriptTemplateShowPage = {
target: ScriptTemplatePageTargetData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ScriptTemplatesIndexPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ScriptTemplatesPageLayout = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ScriptTestReceipt = {
readonly command: string,
readonly arguments: string,
readonly isAdmitted: boolean,
readonly response: boolean | null,
};
export type ScriptTestResult = {
readonly ordinal: number,
readonly trigger: string,
readonly commands: string[],
readonly refusedCommands: string[],
readonly stdout: string,
readonly stderr: string,
readonly exitCode: number,
readonly matches: boolean,
readonly line: number | null,
readonly receipts: ScriptTestReceipt[],
readonly trace: ScriptTraceStep[],
};
export type ScriptTestRunData = {
readonly id: string,
readonly workingVersion: number,
readonly stepCount: number,
readonly source: string,
readonly author: string,
readonly isCancelled: boolean,
readonly scenario: ScriptScenario,
readonly cancelAddress: string,
readonly results: ScriptTestResult[],
readonly flow: FlowGraphData,
};
export type ScriptTestRunResource = {
readonly id: string,
readonly sourceKey: string,
readonly workingVersion: number,
readonly scriptSource: ScriptSource,
readonly scenario: ScriptScenario,
readonly authorId: string,
readonly isCancelled: boolean,
readonly authorEditorBinding?: ScriptEditorBindingResource,
readonly steps: ScriptTestStepResource[],
};
export type ScriptTestStepResource = {
readonly id: string,
readonly runId: string,
readonly ordinal: number,
readonly result: ScriptTestResult,
readonly run?: ScriptTestRunResource,
};
export type ScriptTestSummaryData = {
readonly id: string,
readonly failedSteps: number,
};
export type ScriptTraceStep = {
readonly node: string,
readonly label: string,
readonly port: string | null,
readonly next: string | null,
readonly effects: ScriptStageEffect[],
};
export type StepStatus = 'completed' | 'failed' | 'pending' | 'uncertain';
export type SyntaxForm = 'handler' | 'else_block' | 'end_block' | 'trigger' | 'negation' | 'command_key' | 'expression' | 'text' | 'block' | 'dispatch';
export type TemplateInsertion = 'replace' | 'append';
