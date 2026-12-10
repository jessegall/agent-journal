import { ListPagePagerData } from '../core';
export type AdmissionRefusalCode = 'syntax-invalid' | 'syntax-unsupported' | 'analysis-limit' | 'command-unknown' | 'option-unknown' | 'unresolved-executable' | 'pending-review' | 'class-denied' | 'command-denied' | 'output-hidden' | 'phase-timing' | 'rule-conflict' | 'rule-revision-changed' | 'classification-unavailable' | 'runner-unavailable';
export type AdmissionStatus = 'to_run' | 'already_started';
export type AnalysisLimit = 65536 | 1024 | 32 | 100;
export type BindingType = 'builtin_search_path' | 'project_content' | 'module_package';
export type BundleListItemData = {
readonly module: string,
readonly version: string,
readonly digest: string,
readonly rules: string[],
};
export type BundleListSectionData = {
readonly items: BundleListItemData[],
};
export type CaptureStatus = 'recording' | 'complete' | 'incomplete' | 'corrupt' | 'removed';
export type ClaimedOutcome = 'passed' | 'failed' | 'unknown';
export type ClassificationRuleListItemData = {
readonly id: string,
readonly ruleId: string,
readonly owner: string,
readonly revision: number,
readonly state: string,
readonly reason: string,
};
export type ClassificationStatus = 'active' | 'retired';
export type ClassificationSummaryData = {
readonly isKnown: boolean,
readonly classes: string[],
readonly segments: SegmentSummaryData[],
};
export type DeclarationData = {
readonly revision: number,
readonly operation: string,
readonly spellings: string[],
readonly owner: string,
readonly purpose: string,
readonly outputRequirement: string,
readonly classes: string[],
readonly addedClasses: string[],
readonly removedClasses: string[],
readonly binding: string,
readonly replaces: string[],
readonly contract: string[],
readonly examples: string[],
readonly evidence: string,
readonly missingFields: string[],
};
export type EmptyPolicy = 'invalid' | 'allowed_success';
export type EmptySelection = 'allowed_empty' | 'configuration_problem';
export type EvidenceSource = 'envelope' | 'stdout' | 'stderr' | 'merged';
export type ExampleType = 'positive' | 'negative';
export type ExplainedNodeData = {
readonly id: number,
readonly type: string,
readonly parent: number | null,
readonly excerpt: string,
readonly redirects: string[],
readonly program: string | null,
readonly original: string | null,
readonly classes: string[],
readonly classOrigins: string[],
readonly unresolved: string[],
readonly purpose: string | null,
readonly contract: string[],
};
export type ExplanationData = {
readonly outcome: string,
readonly diagnostic: string | null,
readonly diagnosticPosition: number | null,
readonly executableSegments: number,
readonly nodes: ExplainedNodeData[],
readonly requiredClasses: string[],
readonly isKnown: boolean,
readonly held: HeldSegmentData[],
readonly notice: string,
};
export type FramingType = 'lines' | 'json_lines' | 'json' | 'worker_framed';
export type HeldSegmentData = {
readonly node: number,
readonly code: string,
readonly operation: string,
readonly pauseReason: string,
readonly requestId: string,
readonly requestState: string,
readonly next: string,
};
export type InterpretationStatus = 'awaiting_reader' | 'provisional' | 'valid' | 'invalid' | 'reader_failed';
export type LifecycleStatus = 'queued' | 'running' | 'draining' | 'ended' | 'stopped' | 'lost' | 'spawn_failed' | 'skipped';
export type NodeType = 'simple_command' | 'pipeline' | 'and_list' | 'or_list' | 'sequence' | 'background' | 'negation' | 'group' | 'subshell' | 'command_substitution' | 'process_substitution' | 'redirect' | 'assignment' | 'here_document' | 'comment' | 'unsupported';
export type OperandType = 'path' | 'branch' | 'remote' | 'revision' | 'url' | 'text' | 'pattern' | 'count' | 'name';
export type Outcome = 'passed' | 'findings' | 'execution_error';
export type OutputEncoding = 'utf8' | 'binary';
export type OutputRequirement = 'full' | 'ordinary';
export type OutputStream = 'stdout' | 'stderr' | 'merged';
export type ParseOutcome = 'complete' | 'invalid' | 'unsupported' | 'limit_exceeded' | 'dynamic_expansion' | 'unparsed';
export type PositionPurpose = 'live' | 'replay';
export type ProblemCode = 'output_unrecognized' | 'output_missing' | 'output_incomplete' | 'output_ambiguous' | 'output_encoding' | 'summary_missing' | 'summary_conflict' | 'counts_invalid' | 'progress_total_stale' | 'reader_failed' | 'record_limit' | 'reader_stale' | 'execution_error' | 'exit_unavailable' | 'outcome_conflict' | 'not_normal_run';
export type ProblemData = {
readonly code: string,
readonly stream: string,
readonly start: number,
readonly end: number,
readonly readerRevision: string,
readonly explanation: string,
readonly nextAction: string,
};
export type ProgressType = 'exact_total' | 'tool_percent' | 'indeterminate';
export type ProposalData = {
readonly id: string,
readonly state: string,
readonly currentRevision: number,
readonly author: string,
readonly revisions: DeclarationData[],
};
export type ProposalStatus = 'draft' | 'pending' | 'approved' | 'rejected' | 'withdrawn' | 'superseded';
export type ReaderProofData = {
readonly readerRevisionId: string,
readonly declarationRevision: number,
readonly proofs: string[],
};
export type RecordRole = 'outcome' | 'diagnostic' | 'progress' | 'allowed_noise' | 'summary';
export type RedirectType = 'input' | 'output' | 'append' | 'clobber' | 'read_write' | 'duplicate_input' | 'duplicate_output' | 'close' | 'here_document' | 'here_string';
export type RequestList = {
readonly items: RequestListItemData[],
readonly total: number,
readonly pager: ListPagePagerData,
readonly hasRequests: boolean,
readonly statuses: RequestStatus[],
};
export type RequestListItemData = {
readonly id: string,
readonly operation: string,
readonly line: string,
readonly pauseReason: RequestPauseReason,
readonly state: string,
readonly next: string,
readonly href: string,
};
export type RequestPauseReason = 'unknown_command' | 'reader_required' | 'reader_stale' | 'binding_changed';
export type RequestSort = 'newest' | 'operation';
export type RequestStatus = 'collecting_declaration' | 'awaiting_sample_approval' | 'ready_for_sample' | 'capturing_sample' | 'awaiting_proof' | 'awaiting_approval' | 'active' | 'rejected' | 'withdrawn';
export type RequestWindowData = {
readonly request: RequestListItemData,
readonly steps: string[],
readonly proposals: ProposalData[],
readonly samples: SampleData[],
readonly readers: ReaderProofData[],
readonly unsampledStatuses: number[],
readonly activeRuleId: string | null,
readonly activeRevision: number,
readonly lineDigest: string,
};
export type ResultOutcome = 'unavailable' | 'passed' | 'findings' | 'allowed_empty';
export type ReviewLimit = 1000 | 20 | 8000;
export type RunEventType = 'segment_queued' | 'segment_started' | 'segment_started_inside' | 'segment_ended' | 'segment_skipped' | 'segment_start_failed' | 'segment_stopped' | 'segment_lost' | 'run_stopped' | 'run_finished' | 'heartbeat';
export type RunListItemData = {
readonly id: string,
readonly mode: RunMode,
readonly lifecycle: LifecycleStatus,
readonly operations: string[],
readonly startedAt: string,
};
export type RunLogicalResult = 'succeeded' | 'failed' | 'unknown' | 'stopped';
export type RunMode = 'normal' | 'evidence';
export type RunOutcomeSummaryData = {
readonly runId: string,
readonly label: string,
readonly projectId: string | null,
readonly attemptReference: string,
readonly result: string,
readonly completedAt: string,
readonly canOpenFullRun: boolean,
};
export type RunRequestIntent = 'explicit_request' | 'scheduled_check' | 'retry';
export type RunResultSource = 'signed' | 'journal' | 'provisional';
export type RunSnapshotData = {
readonly runId: string,
readonly sequence: number,
readonly mode: string,
readonly lifecycle: string,
readonly isRunning: boolean,
readonly segments: SegmentSnapshotData[],
};
export type RunWindowData = {
readonly snapshot: RunSnapshotData,
readonly outputs: Record<string, SegmentOutputData[]>,
readonly problems: Record<string, ProblemData[]>,
readonly stopReason: string | null,
};
export type SampleData = {
readonly permitId: string,
readonly line: string,
readonly approvedClasses: string[],
readonly byteCap: number,
readonly secondsCap: number,
readonly runId: string,
readonly segments: string[],
};
export type ScopeType = 'core' | 'module' | 'project';
export type SegmentEndType = 'not_yet' | 'exited' | 'signalled' | 'unavailable';
export type SegmentJoin = 'pipe' | 'and' | 'or' | 'sequence' | 'end';
export type SegmentOutputData = {
readonly stream: string,
readonly startsAt: number,
readonly size: number,
readonly text: string,
};
export type SegmentResultType = 'receipted' | 'evidence_only' | 'unavailable' | 'no_reader' | 'unread' | 'reading';
export type SegmentSnapshotData = {
readonly id: string,
readonly operation: string,
readonly lifecycle: string,
readonly end: string,
readonly capture: string,
readonly isOutputLost: boolean,
readonly elapsedSeconds: number,
readonly bytes: Record<string, number>,
readonly latestLine: string | null,
readonly readerRevisionId: string | null,
readonly reading: string,
readonly resultId: string | null,
readonly outcome: string | null,
readonly problems: string[],
readonly receiptId: string | null,
};
export type SegmentSummaryData = {
readonly program: string | null,
readonly purpose: string,
readonly unresolved: string[],
readonly tools: string[],
};
export type ShellClass = 'read' | 'write' | 'edit' | 'delete' | 'network' | 'process_control' | 'privilege_change' | 'version_control' | 'package_install' | 'verification' | 'build' | 'journal_operation';
export type ShellDialect = 'bash' | 'zsh' | 'sh';
export type ShellEffect = 'reads_only' | 'changes_files' | 'unknown';
export type ShellType = 'ordinary' | 'verification' | 'build' | 'unknown';
export type StepType = 'command' | 'builtin' | 'sequence' | 'and_list' | 'or_list' | 'pipeline' | 'background' | 'negation' | 'group' | 'subshell' | 'substitution' | 'shell';
export type StreamUse = 'separate' | 'merge_allowed';
export type SummaryRule = 'required_terminal_record' | 'not_required';
export type TokenType = 'word' | 'newline' | 'semicolon' | 'background' | 'and_if' | 'or_if' | 'pipe' | 'pipe_both' | 'bang' | 'open_paren' | 'close_paren' | 'open_brace' | 'close_brace' | 'redirect' | 'comment' | 'here_document_body';
export type ToolType = 'pest' | 'phpunit' | 'phpstan' | 'pint_check' | 'pint_fix' | 'commandments_judge' | 'vue_tsc' | 'tsc' | 'vite_build' | 'other';
export type UnresolvedType = 'unknown_program' | 'unknown_option' | 'unknown_subcommand' | 'dynamic_word' | 'unresolved_executable' | 'interpreted_source' | 'unsupported_syntax' | 'unknown_wrapper_option' | 'pending_review';
export type UnsupportedKeyword = 'if' | 'while' | 'until' | 'for' | 'select' | 'case' | 'coproc';
export type WordRole = 'unread' | 'argument' | 'assignment' | 'array_assignment';
export type WordSegmentType = 'literal' | 'single_quoted' | 'double_quoted' | 'escaped' | 'expansion';
