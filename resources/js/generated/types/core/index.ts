import { GatewayOperationType, GatewayOutcome, ShareAuditType, ShareStatus, GatewayEndpointStatus, ShareMemberData, ShareListItemData, GatewayRevisionData, GatewayConfigureSectionData, ShareFiltersData, SharePreviewData, ShareControlsSectionData, ShareRuntimeData, ShareAuditData } from '../sharing';
import { RequestPauseReason, RequestStatus, ClassificationStatus, EvidenceSource, ProposalStatus, RecordRole, ResultOutcome, OutputStream, PositionPurpose, InterpretationStatus, RunLogicalResult, RunResultSource, SegmentEndType, LifecycleStatus, CaptureStatus, RunMode, ShellDialect, RunRequestIntent, RunOutcomeSummaryData, RequestWindowData, RequestSort, RequestList, ClassificationRuleListItemData, BundleListSectionData, RunListItemData, RunWindowData } from '../processes';
import { RepositoryImportData } from '../connections';
import { SignInMethod, SignInStatus, SignInReceiptData, AccountSummaryData, AccountListData, SignInMethodData, AccountStatus, AccountUsageData, AccountStartData } from '../accounts';
import { RequestLogListItemData, StringChoiceOptionData, ServiceGroup, ServiceLogData, ServiceSummaryData, ServicesPageData, RequestLogPageData, RequestLogPageInput, RequestLogEntryData } from '../settings';
import { RecordMenuTargetData } from '../shell';
import { SetupOptionData } from '../setups';
import { LoginInput } from '../web';
export type AccessRuleType = 'explicit_denial' | 'protected_path' | 'unclassified' | 'operation_grant' | 'scope_grant' | 'not_granted';
export type AccessType = 'read' | 'search' | 'create' | 'edit' | 'delete' | 'execute' | 'test' | 'build' | 'network' | 'publish' | 'delegate' | 'admin' | 'inspect_agent_cleanup' | 'create_agent_cleanup' | 'change_agent_cleanup' | 'run_agent_cleanup' | 'control_agent_terminal' | 'configure_agent_dispatch' | 'take_assignment' | 'administer_documents' | 'recover_drafts' | 'read_messages' | 'send_messages' | 'mark_messages_read' | 'pin_messages' | 'change_dock' | 'record_presence' | 'change_start_waits' | 'read_all_messages' | 'administer_messages' | 'configure_agent_start' | 'administer_profiles' | 'request_share' | 'create_shares' | 'edit_shares' | 'configure_processes' | 'administer_processes' | 'verify_restored_output' | 'create_skills' | 'edit_skills' | 'start_task_run' | 'change_task_run' | 'change_shell_request' | 'answer_question' | 'approve_rule' | 'retire_skills';
export type AccountBackupCodesPage = {
codesLabel: string,
copyLabel: string,
downloadLabel: string,
fileName: string,
readonly codes: string[],
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AccountDonePage = {
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AccountDraftData = {
readonly firstName: string,
readonly lastName: string,
readonly email: string,
};
export type AccountEmailPage = {
emailLabel: string,
email: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AccountHeaderData = {
rename: FormData,
readonly id: string,
readonly driver: string,
readonly label: string,
readonly nameRevision: number,
readonly isStartDefault: boolean,
readonly startModel: string | null,
readonly startEffort: string | null,
readonly signIn: SignInMethodData,
readonly status: AccountStatus,
readonly expiresAt: string | null,
readonly usage?: AccountUsageData,
};
export type AccountListItemData = {
readonly account: AccountSummaryData,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string | null,
readonly icon: Icon | null,
readonly mark: ItemMark | null,
readonly markLabel: string | null,
readonly groupLabel?: string,
readonly contextMenu?: RecordMenuTargetData,
};
export type AccountNamePage = {
firstNameLabel: string,
lastNameLabel: string,
readonly draft: AccountDraftData,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AccountPasswordPage = {
passwordLabel: string,
passwordHint: string,
creatingLabel: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AccountRenewalPage = {
renewed: string,
addForm: AccountListData,
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AccountResource = {
readonly id: string,
readonly driver: string,
readonly label: string,
readonly nameRevision: number,
readonly signInMethod: SignInMethod,
readonly startModel: string | null,
readonly startEffort: string | null,
readonly isStartDefault: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly sessionSwitches: SessionSwitchResource[],
};
export type AccountScanPage = {
qrCodeLabel: string,
twoFactorKeyLine: string,
codeLabel: string,
refusedCode: string,
checkingLabel: string,
readonly qrCode: string,
readonly twoFactorKey: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AccountSessionUsageData = {
readonly runningCount: number,
readonly recentStarts: AccountStartData[],
};
export type AccountShowPage = {
account: AccountHeaderData,
sessionUsage: AccountSessionUsageData,
startAccount: StartAccountData,
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AccountTwoStepPage = {
notNowLabel: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AccountWelcomePage = {
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AccountsIndexPage = {
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AccountsNewPage = {
addForm: AccountListData,
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AccountsPageLayout = {
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ActionMethod = 'GET' | 'POST' | 'PATCH' | 'DELETE';
export type ActivityEntryResource = {
readonly id: string,
readonly projectId: string | null,
readonly level: ActivityLevel,
readonly type: ActivityType,
readonly subject: string,
readonly occurredAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly project?: ProjectResource,
actorType: string,
actorId: string,
};
export type ActivityLevel = 1 | 2 | 3;
export type ActivityType = 'read' | 'ran' | 'edited' | 'posted' | 'narrated';
export type AgentFocusResource = {
readonly id: string,
readonly agentId: string,
readonly focusedType: string,
readonly focusedId: string,
readonly focusedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type AgentGeneralPage = {
facts: AgentRunFactList,
agent: AgentHeaderData,
liveSessionId: string | null,
actions: PageActionSetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AgentHeaderData = {
readonly id: string,
readonly name: string,
readonly isRetired: boolean,
readonly tabs: ChildPageTabData[],
};
export type AgentListFilter = '' | 'all';
export type AgentPresence = 'working' | 'idle' | 'retired';
export type AgentProjectResource = {
projectId: string,
mode: WorkspaceMode,
readonly id: string,
readonly agentId: string,
readonly isMain: boolean,
readonly createdAt: string,
readonly agent?: AgentResource,
readonly project?: ProjectResource,
readonly readyFolder?: ProjectFolderResource,
};
export type AgentResource = {
readonly name: string,
readonly projectId: string | null,
readonly profileKey: string,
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
export type AgentRestartResource = {
readonly id: string,
readonly agentId: string,
readonly sessionId: string,
readonly settings: RestartSetting[],
readonly stage: RestartStage,
readonly requestedAt: string,
readonly killDueAt: string,
readonly appliedAt: string | null,
readonly settledAt: string | null,
readonly failure: string | null,
readonly agent?: AgentResource,
readonly session?: AgentSessionResource,
readonly turn?: SessionTurnResource,
};
export type AgentRunFactList = {
readonly id: string,
readonly name: string,
readonly sessionDriver: string | null,
readonly project: string,
readonly profileKey: string,
readonly startedBy: string | null,
readonly createdAt: string | null,
readonly lastWorkedAt: string | null,
readonly stopHoldId?: string,
sessionId: string | null,
sessionDriverLabel: string | null,
sessionModel: string | null,
sessionEffort: string | null,
};
export type AgentRunningToolResource = {
readonly id: string,
readonly agentId: string,
readonly line: string | null,
readonly isRunning: boolean,
readonly changedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly agent?: AgentResource,
};
export type AgentSessionListItemData = {
readonly id: string,
readonly driverLabel: string,
readonly model: string,
readonly effort: string,
readonly startedAt: string | null,
readonly endedAt: string | null,
readonly failure: string | null,
};
export type AgentSessionResource = {
readonly agentId: string,
readonly driverKey: string,
readonly accountId: string,
readonly model: string,
readonly effort: string,
readonly profileKey: string,
readonly startRevision: number,
readonly turnFailure: string | null,
readonly skillGenerationId: string | null,
readonly skillKeys: string[],
readonly turnStatus: TurnStatus,
readonly status: SessionStatus,
readonly endedAt: string | null,
readonly departureRequestedAt: string | null,
readonly lastHeartbeatAt: string | null,
readonly gitObservedAt: string | null,
readonly startCommit: string | null,
readonly startBranch: string | null,
readonly agent?: AgentResource,
readonly agentRestarts: AgentRestartResource[],
readonly authorizedStack?: AgentStackRecordResource,
readonly driver?: SessionDriverResource,
readonly hostMachineFolder?: HostMachineFolderResource,
readonly liveTurn?: SessionTurnResource,
readonly passedUncertifiedStopVerifications: StopVerificationResource[],
readonly policy?: SessionPolicyResource,
readonly projects: SessionProjectResource[],
readonly retainedPages: RetainedPageResource[],
readonly sessionToken?: SessionTokenResource,
readonly skillGeneration?: SkillGenerationResource,
readonly skillReadEntries: SkillReadEntryResource[],
readonly stack?: AgentStackRecordResource,
readonly stopVerifications: StopVerificationResource[],
readonly switch?: SessionSwitchResource,
readonly turns: SessionTurnResource[],
readonly unwatchedTurns: SessionTurnResource[],
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type AgentSessionsPage = {
sessionItems: AgentSessionListItemData[],
agent: AgentHeaderData,
liveSessionId: string | null,
actions: PageActionSetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AgentSheetData = {
readonly key: string,
readonly label: string,
readonly component: PageComponentData,
};
export type AgentStackRecordResource = {
readonly agentId: string,
readonly version: number,
readonly status: StackStatus,
readonly hasTickingFrames: boolean,
readonly closedAt: string | null,
readonly heldAt: string | null,
readonly engineFrameTimes: EngineFrameTimeResource[],
readonly hookCalls: HookCallResource[],
readonly measurementLog?: StackMeasurementLogResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type AgentStartChoiceResource = {
readonly agentId: string,
readonly driver: string,
readonly model: string,
readonly accountId: string | null,
readonly accountRevision: number | null,
readonly effort: string | null,
readonly agent?: AgentResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type AgentStopResource = {
readonly id: string,
readonly agentId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly agent?: AgentResource,
readonly session?: AgentSessionResource,
};
export type AgentSubagentsPage = {
subagentItems: ListPageItemData[],
agent: AgentHeaderData,
liveSessionId: string | null,
actions: PageActionSetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AgentToolCallResource = {
readonly id: string,
readonly tool: string,
readonly arguments: string,
readonly result: string,
readonly outcome: string,
readonly milliseconds: number,
readonly createdAt: string,
readonly updatedAt: string,
actorType: string,
actorId: string,
};
export type AgentsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AgentsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type AppCodeChallengePage = {
codeLabel: string,
switchLabel: string,
refusedCode: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type AssignmentData = {
readonly type: string,
readonly id: string,
readonly name: string,
readonly reference: string,
};
export type AssignmentOutcomeType = 'changed' | 'unchanged' | 'skipped_finished';
export type AssignmentReason = 'assigned' | 'reassigned' | 'unassigned' | 'retired' | 'project_changed';
export type AttributeMatch = 'exact' | 'implementing';
export type BackupCodeChallengePage = {
codeLabel: string,
switchLabel: string,
refusedCode: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type BuiltinCommand = 'cd' | 'pwd' | 'true' | ':' | 'false' | 'export' | 'unset' | 'echo' | 'printf';
export type ChildChange = 'creates' | 'updates' | 'deletes';
export type ChildPageTabData = {
readonly key: string,
readonly label: string,
readonly count?: number,
readonly href: string,
readonly only: string[],
};
export type ClassificationRuleResource = {
readonly projectId: string,
readonly ruleId: string,
readonly activeRevisionId: string,
readonly status: ClassificationStatus,
readonly stateReason: string,
readonly activeRevision?: RuleRevisionResource,
readonly project?: ProjectResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
scopeType: string,
scopeOwner: string,
scopeVersion: string,
};
export type ClaudeTool = 'Bash' | 'Edit' | 'MultiEdit' | 'Write' | 'NotebookEdit' | 'Read' | 'Glob' | 'Grep' | 'LS' | 'WebFetch' | 'WebSearch' | 'TodoWrite' | 'ToolSearch' | 'ListMcpResourcesTool' | 'ReadMcpResourceTool' | 'ReadMcpResourceDirTool' | 'Skill';
export type CodexTool = 'Bash' | 'write_stdin' | 'apply_patch' | 'tool_search' | 'list_mcp_resources' | 'list_mcp_resource_templates' | 'read_mcp_resource';
export type CommandAdmissionStage = 'before_middleware' | 'before_handler';
export type CommandEffectType = 'recovery' | 'state_change' | 'assignment_change';
export type CommandOriginStatus = 'eligible' | 'stale' | 'target_unavailable';
export type CommandScopeType = 'all' | 'command' | 'owner';
export type ConditionOutcome = 'match' | 'no_match' | 'unavailable';
export type ConfirmedProjectExport = {
readonly exportKey: string | null,
readonly projectId: string | null,
};
export type ContainerUsage = {
readonly cpuPercent: number | null,
readonly memoryBytes: number,
readonly memoryLimitBytes: number,
};
export type ContextStartType = 'start' | 'clear' | 'resume' | 'compact';
export type CoreToolName = 'outputs_read';
export type CreationFieldData = {
readonly name: string,
readonly label: string,
readonly isMultiline: boolean,
readonly options: CreationOptionData[],
};
export type CreationOptionData = {
readonly value: string,
readonly label: string,
};
export type DisabledSkillResource = {
readonly skillKey: string,
actorType: string,
actorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type DiscoveryProfile = 'agent' | 'writing-subagent' | 'read-only-subagent' | 'script-editor';
export type DispatchSetting = 'journal' | 'native';
export type DraftQuestionData = {
readonly prompt: string,
readonly suggestions: string[],
};
export type DriverFrameType = 'ready' | 'prompt accepted' | 'completed' | 'failed' | 'thinking';
export type DriverLifecycle = 'starting' | 'ready' | 'busy' | 'stopping' | 'stopped';
export type DriverLookData = {
readonly family: string,
readonly label: string,
readonly aliases: string[],
readonly markUrl: string,
readonly markTone: MarkTone,
readonly signInCode: SignInCodeDirection,
readonly models: string[],
readonly efforts: string[],
readonly defaultEffort: string,
};
export type DriverPermission = 'allow' | 'deny';
export type DriverStopDecision = 'block';
export type EngineFrameTimeResource = {
readonly id: string,
readonly settledAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly stack?: AgentStackRecordResource,
};
export type EntryType = 'file' | 'folder' | 'link';
export type EvidencePermitResource = {
readonly projectId: string | null,
readonly workingFolder: string,
readonly sourceLine: string,
readonly runnerType: string,
readonly runnerId: string,
readonly byteCap: number,
readonly secondsCap: number,
readonly expiresAt: string,
readonly consumedAt: string | null,
readonly processRunId: string | null,
readonly shellRequestId: string | null,
readonly processRun?: ProcessRunResource,
readonly project?: ProjectResource,
readonly shellRequest?: ShellRequestResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type EvidenceReadResource = {
readonly id: string,
readonly projectId: string | null,
readonly actorType: string,
readonly actorId: string,
readonly processRunId: string,
readonly segmentRunId: string,
readonly source: EvidenceSource,
readonly firstByte: number,
readonly endByte: number,
readonly readAt: string,
readonly processRun?: ProcessRunResource,
readonly project?: ProjectResource,
readonly segmentRun?: SegmentRunResource,
};
export type ExecutionModeType = 'protected_host' | 'required_container';
export type FactDeliveryStatus = 'pending' | 'claimed' | 'delivered' | 'failed' | 'cancelled';
export type FactoryResetText = {
readonly heading: string,
readonly headingDescription: string,
readonly group: string,
readonly title: string,
readonly description: string,
readonly action: string,
readonly question: string,
readonly warning: string,
readonly cancel: string,
readonly confirm: string,
readonly requestedTitle: string,
readonly requestedDescription: string,
};
export type FailureReason = 'source_unavailable' | 'storage_failed' | 'position_rejected' | 'batch_invalid';
export type FileAccess = 'read' | 'write';
export type FileOperation = 'create' | 'edit' | 'delete' | 'write';
export type FolderReportStatus = 'waiting' | 'confirmed' | 'refused' | 'expired' | 'unavailable';
export type FormData = {
readonly name: string,
readonly title: string,
readonly url: string,
readonly fields: CreationFieldData[],
readonly sendLabel: string,
readonly confirmation: string,
readonly draftNoun: string | null,
readonly guidedWay: string,
readonly allowsGlobal: boolean,
readonly usesProject?: boolean,
};
export type FrameLiveness = 'live' | 'finished' | 'disabled';
export type GatewaysPage = {
readonly isSharingRunning: boolean,
readonly revisions: GatewayRevisionData[],
readonly configure: GatewayConfigureSectionData,
title?: string | null,
};
export type GeneratedSkillData = {
readonly key: string,
readonly owner: string,
readonly revision: number | null,
readonly markdown: string,
readonly digest: string,
};
export type GenerationStatus = 'ready' | 'failed' | 'retired';
export type GlobalGroupResource = {
readonly id: string,
readonly name: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type GroupSignal = 'TERM' | 'KILL';
export type GroupSwitch = 'on' | 'off' | 'inherit';
export type HomeFigureData = {
readonly value: string,
readonly label: string,
};
export type HomeNeedData = {
readonly label: string,
readonly line: string,
readonly actionLabel: string,
readonly href: string,
readonly tone: Tone,
readonly panel?: RecordPanelData,
};
export type HomePage = {
headline: string,
needs: HomeNeedData[],
figures: HomeFigureData[],
unread?: HomeUnreadData,
date: string,
weekLabel: string,
needsLabel: string,
title?: string | null,
};
export type HomeUnreadData = {
readonly label: string,
readonly href: string,
};
export type HookCallResource = {
readonly id: string,
readonly agentId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type HookEvent = 'SessionStart' | 'UserPromptSubmit' | 'PreToolUse' | 'PostToolUse' | 'Stop' | 'StopFailure' | 'SessionEnd';
export type HostMachineFolderResource = {
readonly id: string,
readonly projectId: string,
readonly hostMachineName: string,
readonly path: string,
readonly createdAt: string | null,
readonly project?: ProjectResource,
readonly reportingAttempts: ProjectExportAttemptResource[],
};
export type Icon = 'home' | 'speech' | 'plan' | 'todos' | 'rules' | 'document' | 'report' | 'command' | 'page' | 'sidebar-collapse' | 'sidebar-expand' | 'sign-out' | 'keyboard' | 'activity' | 'accounts' | 'connections' | 'sequence' | 'clock' | 'settings' | 'agents' | 'profiles' | 'skill' | 'folder' | 'github' | 'laptop' | 'file' | 'term' | 'refresh' | 'start' | 'arrow' | 'back' | 'plus' | 'tick' | 'memory' | 'chip' | 'bolt' | 'minimize' | 'records';
export type InboxMemberResource = {
readonly id: string,
readonly inboxId: string,
readonly actorType: string,
readonly actorId: string,
readonly joinedAt: string,
readonly leftAt: string | null,
readonly inbox?: InboxResource,
};
export type InboxMemberSetResource = {
readonly memberKey: string,
readonly inboxId: string,
readonly inbox?: InboxResource,
};
export type InboxResource = {
readonly id: string,
readonly name: string | null,
readonly label: string,
readonly forwardsMembers: boolean,
readonly lastMessageNumber: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly activeMembers: InboxMemberResource[],
readonly memberSet?: InboxMemberSetResource,
readonly members: InboxMemberResource[],
readonly messages: MessageResource[],
readonly uploads: UploadResource[],
};
export type InstallationFaultCode = 'missing' | 'stopped' | 'unhealthy' | 'failed-step';
export type InstallationServiceType = 'service' | 'step';
export type ItemMark = 'locked' | 'busy' | 'done' | 'failed';
export type KeptHandOverOutcome = 'taken' | 'refused';
export type LayoutMenuData = {
readonly key: string,
readonly label: string,
readonly groups: LayoutMenuGroupData[],
};
export type LayoutMenuGroupData = {
readonly key: string,
readonly items: LayoutMenuItemData[],
};
export type LayoutMenuItemData = {
readonly key: string,
readonly label: string,
readonly operation: MenuRouteData | MenuDialogData | MenuCopyData,
readonly icon?: Icon,
readonly disabledReason?: string,
readonly confirmation?: MenuConfirmationData,
};
export type LinkedFolderSection = {
readonly hostMachineName: string,
readonly path: string,
readonly line: string,
};
export type ListFiltersData = {
readonly listHref: string,
readonly choices: PageLinkData[],
readonly search?: ListPageSearchData,
};
export type ListFrameData = {
readonly title: string,
readonly actions: PageActionSetData,
readonly views: PageLinkData[],
readonly note: string | null,
readonly empty: PageNoticeData,
readonly start?: PageNoticeData,
readonly itemComponent?: PageComponentData,
readonly slotComponent?: PageComponentData,
readonly forms: FormData[],
};
export type ListPageItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly href: string | null,
readonly icon: Icon | null,
readonly mark: ItemMark | null,
readonly markLabel: string | null,
readonly groupLabel?: string,
readonly contextMenu?: RecordMenuTargetData,
};
export type ListPagePagerData = {
readonly page: number,
readonly lastPage: number,
readonly first_page_url: string | null,
readonly prev_page_url: string | null,
readonly next_page_url: string | null,
readonly last_page_url: string | null,
};
export type ListPageSearchData = {
readonly label: string | null,
readonly words: string,
readonly parameter: string,
readonly clears: string[],
readonly noMatch: string,
readonly clearLabel: string,
};
export type ListResultsData = {
readonly items: ListPageItemData[],
readonly pager: ListPagePagerData,
readonly total: number,
readonly isBlank: boolean,
};
export type ListenerLane = 'in-command-transaction' | 'after-commit' | 'durable';
export type LoginPage = {
emailLabel: string,
passwordLabel: string,
rememberLabel: string,
signingInLabel: string,
wrongNote: string,
throttledNote: string,
readonly form: LoginInput,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type MachineCapacity = {
readonly cores: number,
readonly memoryBytes: number,
};
export type MachineUsage = {
readonly cpuPercent: number | null,
readonly memoryTotal: number,
readonly memoryUsed: number,
readonly diskTotal: number,
readonly diskUsed: number,
};
export type MarkTone = 'own' | 'current-color';
export type MenuConfirmationData = {
readonly question: string,
readonly confirmLabel: string,
};
export type MenuCopyData = {
readonly type: 'copy',
};
export type MenuDialogData = {
readonly key: string,
readonly type: 'dialog',
};
export type MenuRouteData = {
readonly href: string,
readonly method: ActionMethod,
readonly type: 'route',
};
export type MessageHandlingResource = {
readonly id: string,
readonly messageId: string,
readonly readerType: string,
readonly readerId: string,
readonly isExclusive: boolean,
readonly grantedAt: string,
readonly deliveredAt: string | null,
readonly message?: MessageResource,
};
export type MessagePurpose = 'message' | 'reaction';
export type MessageReadEntryResource = {
readonly id: string,
readonly messageId: string,
readonly readerType: string,
readonly readerId: string,
readonly readAt: string,
readonly lastReadAt: string,
readonly message?: MessageResource,
};
export type MessageResource = {
readonly inboxId: string,
readonly senderType: string,
readonly senderId: string,
readonly driverKey: string | null,
readonly body: string,
readonly number: number,
readonly handlingRevision: number,
readonly deliveredAt: string | null,
readonly deliveryFailedAt: string | null,
readonly deliveryFailure: string | null,
readonly targetMessageId: string | null,
readonly handlings: MessageHandlingResource[],
readonly inbox?: InboxResource,
readonly reads: MessageReadEntryResource[],
readonly replies: MessageResource[],
readonly target?: MessageResource,
readonly uploads: UploadResource[],
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type MiddlewareStage = 'before_transaction' | 'inside_transaction';
export type ModelTier = 1 | 2 | 3 | 4;
export type ModuleRuleBundleResource = {
readonly id: string,
readonly projectId: string,
readonly module: string,
readonly version: string,
readonly approvedAt: string,
readonly project?: ProjectResource,
approverType: string,
approverId: string,
};
export type MountType = 'bind' | 'volume' | 'tmpfs';
export type NotificationChangeItem = {
readonly version: string,
readonly type: NotificationMutationType,
readonly receiptId: string,
readonly item?: NotificationItem,
};
export type NotificationChangeResource = {
readonly id: string,
readonly version: number,
readonly mutationType: NotificationMutationType,
readonly sequence: number,
readonly createdAt: string | null,
readonly scope?: NotificationScopeResource,
};
export type NotificationDestination = {
readonly key: string,
readonly id: string,
readonly url: string,
readonly projectId: string | null,
};
export type NotificationHistoryResetData = {
readonly isReset: boolean,
};
export type NotificationItem = {
readonly id: string,
readonly sequence: number,
readonly readAt: string | null,
readonly title: string,
readonly target?: NotificationDestination,
};
export type NotificationMutationType = 'create' | 'update' | 'remove';
export type NotificationOccurrenceResource = {
readonly id: string,
readonly occurrenceKey: string,
readonly sourceType: NotificationSourceType,
readonly targetKey: string,
readonly targetId: string,
readonly createdAt: string | null,
readonly notificationReceipts: NotificationReceiptResource[],
};
export type NotificationReceiptResource = {
readonly id: string,
readonly occurrenceId: string,
readonly sequence: number,
readonly readAt: string | null,
readonly hiddenAt: string | null,
readonly createdAt: string | null,
readonly occurrence?: NotificationOccurrenceResource,
readonly scope?: NotificationScopeResource,
};
export type NotificationScopeResource = {
readonly scopeKey: string,
readonly recipientType: string,
readonly recipientId: string,
readonly nextSequence: number,
readonly mutationVersion: number,
readonly unreadCount: number,
readonly markAllThrough: number | null,
readonly markAllAfter: number,
readonly changes: NotificationChangeResource[],
readonly receipts: NotificationReceiptResource[],
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type NotificationSourceType = 'question' | 'report' | 'merge_ask' | 'run_outcome';
export type NumberGroupResource = {
readonly id: string,
readonly holderType: string,
readonly holderId: string,
readonly recordType: string,
readonly lastNumber: number,
readonly retiredAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly shares: ShareResource[],
readonly skills: SkillResource[],
};
export type OfflineReplyMode = 'neutral' | 'refuse';
export type OlderRequestsData = {
readonly items: RequestLogListItemData[],
readonly nextBeforeId: string | null,
};
export type OpeningJournalPage = {
readonly address: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
title?: string | null,
};
export type OutputAssessmentResource = {
readonly id: string,
readonly projectId: string | null,
readonly interpretation: InterpretationStatus,
readonly outcome: ResultOutcome,
readonly createdAt: string,
readonly project?: ProjectResource,
readonly readerRevision?: ReaderRevisionResource,
readonly replacesAssessment?: OutputAssessmentResource,
readonly ruleRevision?: RuleRevisionResource,
readonly segmentRun?: SegmentRunResource,
segmentRunId: string,
readerRevisionId: string,
ruleRevisionId: string,
};
export type OutputChunkResource = {
readonly id: string,
readonly segmentRunId: string,
readonly stream: OutputStream,
readonly offset: number,
readonly length: number,
readonly digest: string,
readonly capturedAt: string,
readonly storagePath: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly segmentRun?: SegmentRunResource,
};
export type PageActionData = {
readonly label: string,
readonly icon: Icon | null,
readonly href: string | null,
readonly dialog: string | null,
readonly options: PageActionData[],
readonly isDrafted: boolean,
readonly optionsLabel: string | null,
readonly only: string[],
};
export type PageActionSetData = {
readonly primary?: PageActionData,
readonly secondary: PageActionData[],
readonly menu: PageActionData[],
readonly menuLabel: string,
};
export type PageComponentData = {
readonly owner: string | null,
readonly path: string,
};
export type PageData = 'update' | 'services' | 'requestLog' | 'toolCalls' | 'signInReceipt' | 'tests' | 'script' | 'turnThinking' | 'notificationHead' | 'agents' | 'tasks' | 'problems' | 'setupRun' | 'projects' | 'exportAttempt' | 'accounts' | 'integrations' | 'skills' | 'profiles' | 'templates' | 'plans' | 'documents' | 'reports' | 'comments' | 'shares' | 'rules' | 'reminders' | 'sequences' | 'sequenceRuns' | 'settings' | 'chatMembers' | 'chatUnread' | 'chatCommand';
export type PageLinkData = {
readonly label: string,
readonly href: string,
readonly isCurrent: boolean,
};
export type PageNoticeData = {
readonly icon: Icon,
readonly title: string,
readonly text: string,
};
export type PagePanelData = {
readonly key: string,
readonly label: string,
readonly component: string,
};
export type PaginationData = {
readonly page: number,
readonly lastPage: number,
readonly total: number,
};
export type PaletteHitData = {
readonly sourceKey: string,
readonly sourceLabel: string,
readonly title: string,
readonly excerpt: string,
readonly score: number,
readonly recordType: string,
readonly recordId: string,
readonly locationLabel: string | null,
readonly href: string | null,
};
export type PaletteSourceData = {
readonly key: string,
readonly label: string,
readonly display: string,
readonly icon: Icon,
};
export type PendingAgentMessageResource = {
readonly id: string,
readonly originType: string,
readonly originId: string,
readonly requestsAttention: boolean,
readonly createdAt: string | null,
readonly updatedAt: string | null,
actorType: string,
actorId: string,
};
export type Permission = 'shared' | 'owner-only' | 'open' | 'pass-through';
export type PermissionRevocationResource = {
readonly id: string,
readonly permissionSource: string,
readonly revokedByType: string,
readonly revokedById: string,
readonly revokedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type PolicyGrant = {
readonly policy: string,
readonly access: AccessType,
};
export type ProcessEventResource = {
readonly id: string,
readonly processRunId: string,
readonly sequence: number,
readonly type: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly processRun?: ProcessRunResource,
};
export type ProcessOutputResource = {
readonly id: string,
readonly number: number,
readonly projectId: string | null,
readonly processRunId: string,
readonly actorType: string | null,
readonly actorId: string | null,
readonly waitedSeconds: number | null,
readonly movedAt: string,
readonly movedOnAt: string | null,
readonly processRun?: ProcessRunResource,
readonly project?: ProjectResource,
};
export type ProcessRunResource = {
readonly mode: RunMode,
readonly origin: RunOrigin,
readonly watchedAcceptedAt: string | null,
readonly projectId: string | null,
readonly actorType: string | null,
readonly actorId: string | null,
readonly dialect: ShellDialect,
readonly registryRevision: string,
readonly policyRevision: string,
readonly stopReason: string | null,
readonly staleReason: string,
readonly updateSequence: number,
readonly workingFolder: string,
readonly waitPolicy: WaitPolicy,
readonly waitVetoNode: number | null,
readonly waitVetoReason: string,
readonly foregroundSeconds: number,
readonly readerDeadlineAt: string | null,
readonly consumedAt: string | null,
readonly heartbeatAt: string | null,
readonly shownAt: string | null,
readonly stopRequestedAt: string | null,
readonly requestIntent: RunRequestIntent,
readonly responsibleType: string | null,
readonly responsibleId: string | null,
readonly attemptOutcome?: RunOutcomeResource,
readonly events: ProcessEventResource[],
readonly evidencePermits: EvidencePermitResource[],
readonly evidenceReads: EvidenceReadResource[],
readonly newestSegment?: SegmentRunResource,
readonly outcomes: RunOutcomeResource[],
readonly processOutputs: ProcessOutputResource[],
readonly project?: ProjectResource,
readonly recentlyWrittenSegments: SegmentRunResource[],
readonly resultReceipts: ResultReceiptResource[],
readonly runResultConflicts: RunResultConflictResource[],
readonly segments: SegmentRunResource[],
id: string,
createdAt: string | null,
updatedAt: string | null,
lifecycle: LifecycleStatus,
captureState: CaptureStatus,
startedAt: string | null,
endedAt: string | null,
};
export type ProfileAudience = 'anyone' | 'owner' | 'coordinator' | 'writable';
export type ProfileDriverDefault = {
readonly driver: string,
readonly model: string | null,
readonly effort: string | null,
};
export type ProfileDriverDefaultSet = {
readonly drivers: ProfileDriverDefault[],
};
export type ProfileResource = {
readonly key: string,
readonly label: string,
readonly description: string,
};
export type ProfileRule = {
readonly number: number,
readonly text: string,
};
export type ProfileRuleGroup = {
readonly label: string,
readonly rules: ProfileRule[],
};
export type ProfileRuleGroupResult = {
readonly groups: ProfileRuleGroup[],
readonly isRead: boolean,
};
export type ProjectAgentItem = {
readonly id: string,
readonly name: string,
readonly line: string,
readonly worksHere: boolean,
readonly mode: WorkspaceMode | null,
readonly isMain: boolean,
};
export type ProjectAgentList = {
readonly agents: ProjectAgentItem[],
readonly pager: ListPagePagerData,
};
export type ProjectChoiceData = {
readonly id: string,
readonly label: string,
readonly isReady: boolean,
readonly allowsWorktrees: boolean,
readonly item: ListPageItemData,
};
export type ProjectConnectionChoice = {
readonly title: string,
readonly description: string,
readonly icon: Icon,
readonly heading: string,
};
export type ProjectConnectionDialogText = {
readonly connectedTitle: string,
readonly connectedLine: string,
readonly connectedMark: string,
readonly clonedLine: string,
readonly addingTitle: string,
readonly repositoryWord: string,
readonly chooseRepositoryTitle: string,
readonly commandRefused: string,
readonly cloneStarting: string,
readonly reportedFolder: string,
readonly confirmRemoteHint: string,
readonly confirmHint: string,
readonly endedTitle: string,
readonly endedLine: string,
readonly commandMaking: string,
readonly waysLine: string,
readonly listedLabel: string,
readonly connectAnother: string,
readonly openProject: string,
readonly chooseAnotherRepository: string,
readonly tryAgain: string,
readonly stopClone: string,
readonly close: string,
readonly chooseAgain: string,
readonly confirmFolder: string,
readonly newCommand: string,
readonly cancel: string,
readonly back: string,
};
export type ProjectConnectionText = {
readonly heading: string,
readonly question: string,
readonly connectingFolder: string,
readonly repository: ProjectConnectionChoice,
readonly folder: ProjectConnectionChoice,
readonly cli: ProjectConnectionChoice,
readonly instructions: string[],
readonly dialog: ProjectConnectionDialogText,
};
export type ProjectData = {
readonly id: string,
readonly key: string,
readonly label: string,
};
export type ProjectExportAttemptData = {
id: string,
status: ProjectExportAttemptStatus,
folderName: string | null,
reportedPath: string | null,
hostMachineName: string | null,
expiresAt: string,
};
export type ProjectExportAttemptResource = {
readonly id: string,
readonly status: ProjectExportAttemptStatus,
readonly folderName: string | null,
readonly reportedPath: string | null,
readonly hostMachineName: string | null,
readonly expiresAt: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly linkedFolder?: HostMachineFolderResource,
actorType: string,
actorId: string,
};
export type ProjectExportAttemptStatus = 'waiting' | 'reported' | 'confirmed' | 'cancelled';
export type ProjectExportListItemData = {
readonly id: string,
readonly name: string,
readonly machinePath: string,
readonly projectId: string | null,
readonly status: ProjectFolderStatus | null,
readonly diagnostic: string | null,
readonly isBound: boolean,
};
export type ProjectFolderDiagnostic = 'export_missing' | 'export_not_a_folder' | 'export_not_writable' | 'exclude_not_writable' | 'write_not_kept' | 'write_not_owned_by_agents' | 'marker_folder_not_a_folder' | 'marker_missing' | 'marker_of_another_folder' | 'marker_unreadable' | 'source_identity_changed' | 'not_a_plain_git_checkout' | 'submodules_not_supported' | 'moved_working_tree_not_supported' | 'no_free_branch_name' | 'branch_missing' | 'unknown_folder_at_worktree_path' | 'worktree_busy_or_locked' | 'worktree_has_local_files' | 'worktree_not_registered' | 'worktree_on_another_branch' | 'worktree_still_there';
export type ProjectFolderOperationType = 'prepare' | 'inspect';
export type ProjectFolderResource = {
readonly projectId: string,
readonly sourceIdentity: string | null,
readonly generation: number,
readonly status: ProjectFolderStatus,
readonly diagnostic: string | null,
readonly allowsDirectWrite: boolean,
readonly writeDiagnostic: string | null,
readonly allowsWorktrees: boolean,
readonly worktreeDiagnostic: string | null,
readonly project?: ProjectResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ProjectFolderStatus = 'preparing' | 'ready' | 'failed' | 'removed';
export type ProjectHeaderData = {
readonly project: ProjectData,
readonly hasReadyFolder: boolean,
readonly isDisconnectable: boolean,
readonly linkedFolder?: LinkedFolderSection,
readonly isWritable: boolean,
readonly allowsWorktrees: boolean,
readonly worktreeDiagnostic: string | null,
};
export type ProjectResource = {
readonly id: string,
readonly key: string,
readonly label: string,
readonly folderName: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly activityEntries: ActivityEntryResource[],
readonly agentProjects: AgentProjectResource[],
readonly agents: AgentResource[],
readonly classificationRules: ClassificationRuleResource[],
readonly evidencePermits: EvidencePermitResource[],
readonly evidenceReads: EvidenceReadResource[],
readonly folders: ProjectFolderResource[],
readonly linkedFolder?: HostMachineFolderResource,
readonly moduleRuleBundles: ModuleRuleBundleResource[],
readonly outputAssessments: OutputAssessmentResource[],
readonly processOutputs: ProcessOutputResource[],
readonly processRuns: ProcessRunResource[],
readonly readerProofs: ReaderProofResource[],
readonly readerRevisions: ReaderRevisionResource[],
readonly removingWorktrees: ProjectWorktreeResource[],
readonly resultReceipts: ResultReceiptResource[],
readonly retainedWorktrees: ProjectWorktreeResource[],
readonly ruleProposals: RuleProposalResource[],
readonly ruleRevisions: RuleRevisionResource[],
readonly sessionProjects: SessionProjectResource[],
readonly shares: ShareResource[],
readonly shellCommandClassifications: ShellCommandClassificationResource[],
readonly shellRequests: ShellRequestResource[],
readonly worktrees: ProjectWorktreeResource[],
};
export type ProjectSelectionType = 'all' | 'project' | 'none';
export type ProjectShowPage = {
project: ProjectHeaderData,
assignedAgents: ProjectAgentList,
otherAgents: ProjectAgentList,
worktrees: ProjectWorktreeList,
projectFolder: ProjectExportListItemData | null,
readonly projects: ProjectData[],
readonly exportItems: ProjectExportListItemData[],
readonly exportRefusal: string | null,
readonly exportAttempt: ProjectExportAttemptData | null,
readonly exportAvailability: string | null,
readonly githubAccount: RepositoryAccountData,
readonly machineFolders: HostMachineFolderResource[],
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ProjectWorktreeItem = {
readonly id: string,
readonly agentName: string,
readonly branch: string,
readonly baseCommit: string | null,
readonly path: string,
readonly status: ProjectWorktreeStatus,
readonly diagnostic: string | null,
};
export type ProjectWorktreeList = {
readonly worktrees: ProjectWorktreeItem[],
readonly pager: ListPagePagerData,
};
export type ProjectWorktreeResource = {
readonly projectId: string,
readonly agentId: string,
readonly folderGeneration: number,
readonly branch: string,
readonly baseCommit: string | null,
readonly relativePath: string,
readonly status: ProjectWorktreeStatus,
readonly diagnostic: string | null,
readonly agent?: AgentResource,
readonly project?: ProjectResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ProjectWorktreeStatus = 'preparing' | 'ready' | 'failed' | 'removing' | 'removed';
export type ProjectsIndexPage = {
readonly projects: ProjectData[],
readonly exportItems: ProjectExportListItemData[],
readonly exportRefusal: string | null,
readonly exportAttempt: ProjectExportAttemptData | null,
readonly exportAvailability: string | null,
readonly githubAccount: RepositoryAccountData,
readonly machineFolders: HostMachineFolderResource[],
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ProjectsPageLayout = {
readonly projects: ProjectData[],
readonly exportItems: ProjectExportListItemData[],
readonly exportRefusal: string | null,
readonly exportAttempt: ProjectExportAttemptData | null,
readonly exportAvailability: string | null,
readonly githubAccount: RepositoryAccountData,
readonly machineFolders: HostMachineFolderResource[],
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type ReadEntitlementType = 'grant' | 'named' | 'resolver';
export type ReadEvidence = 'claude-skill-tool' | 'full-file-read';
export type ReadLock = 'for update' | 'for key share' | 'for update skip locked';
export type ReadView = 'summary' | 'context';
export type ReaderAction = 'observe' | 'participate';
export type ReaderDefinition = {
readonly rules: RecordRule[],
readonly count_fields: string[],
readonly total_field: string | null,
readonly failure_field: string | null,
readonly max_record_bytes: number,
readonly millisecond_budget: number,
};
export type ReaderPage = {
readonly title: string,
readonly subtitle: string | null,
readonly actions: PageActionSetData,
readonly tabs: PageLinkData[],
};
export type ReaderPositionResource = {
readonly id: string,
readonly segmentRunId: string,
readonly readerRevisionId: string,
readonly purpose: PositionPurpose,
readonly interpretation: InterpretationStatus,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly readerRevision?: ReaderRevisionResource,
readonly segmentRun?: SegmentRunResource,
};
export type ReaderProofResource = {
readonly id: string,
readonly readerRevisionId: string,
readonly ruleProposalRevisionId: string,
readonly createdAt: string,
readonly project?: ProjectResource,
readonly proposalRevision?: RuleProposalRevisionResource,
readonly readerRevision?: ReaderRevisionResource,
readonly shellRequest?: ShellRequestResource,
actorType: string,
actorId: string,
projectId: string,
shellRequestId: string,
};
export type ReaderRevisionResource = {
readonly id: string,
readonly declarationRevision: number,
readonly operation: string,
readonly contractLabel: string,
readonly createdAt: string,
readonly outputAssessments: OutputAssessmentResource[],
readonly project?: ProjectResource,
readonly proofs: ReaderProofResource[],
readonly readerPositions: ReaderPositionResource[],
readonly resultReceipts: ResultReceiptResource[],
readonly shellRequest?: ShellRequestResource,
actorType: string,
actorId: string,
projectId: string,
shellRequestId: string,
};
export type ReceiptChange = 'mark-read' | 'hide';
export type ReceiptStatus = 'taken' | 'completed' | 'refused' | 'expired';
export type RecordCard = {
readonly type: string,
readonly id: string,
readonly number: string,
readonly label: string,
readonly title: string,
readonly abstract: string | null,
readonly route: string | null,
};
export type RecordChangeType = 'created' | 'changed';
export type RecordPanelData = {
readonly recordType: string,
readonly recordKey: string,
readonly label: string,
};
export type RecordRule = {
readonly role: RecordRole,
readonly pattern: string,
};
export type RefusalCode = 'invalid_input' | 'unauthenticated' | 'forbidden' | 'record_unavailable' | 'state_blocked' | 'conflict' | 'request_key_conflict' | 'request_key_expired' | 'stale_continuation' | 'busy' | 'unavailable' | 'cancelled' | 'deadline_expired' | 'outcome_unknown' | 'unsupported_version' | 'profiles_unavailable' | 'admission_refused';
export type ReplyType = 'delegate' | 'allow' | 'deny' | 'rewrite';
export type ReportLineType = 'line' | 'error' | 'output';
export type RepositoryAccountData = {
readonly isConnected: boolean,
readonly login?: string,
readonly connectHref?: string,
readonly tokenAddress?: string,
readonly handoverAddress?: string,
readonly importAddress?: string,
readonly latestImport?: RepositoryImportData,
readonly signInAddress?: string,
readonly signInPollAddress?: string,
readonly signInCancelAddress?: string,
readonly localCliAddress?: string,
};
export type RequestLogEntryResource = {
id: string,
method: string,
path: string,
routeName: string | null,
status: number,
durationMs: number,
actorType: string | null,
actorId: string | null,
createdAt: string,
readonly queriesRun: number,
readonly modelsLoaded: number,
readonly requestBody: string | null,
readonly isRequestBodyCut: boolean,
readonly responseContentType: string | null,
readonly responseBody: string | null,
readonly isResponseBodyCut: boolean,
};
export type ResourceType = 'path' | 'destination' | 'record';
export type RestartFailure = 'session-ended' | 'not-woken';
export type RestartSetting = 'projects' | 'model' | 'effort';
export type RestartStage = 'waiting' | 'stopping' | 'restarted' | 'failed';
export type ResultReceiptResource = {
readonly id: string,
readonly projectId: string | null,
readonly processRunId: string,
readonly attempt: number,
readonly workFingerprint: string,
readonly outputAssessmentId: string,
readonly outcome: ResultOutcome,
readonly publishedAt: string,
readonly outputAssessment?: OutputAssessmentResource,
readonly processRun?: ProcessRunResource,
readonly project?: ProjectResource,
readonly readerRevision?: ReaderRevisionResource,
readonly ruleRevision?: RuleRevisionResource,
readonly segmentRun?: SegmentRunResource,
readonly supersededBy?: ResultReceiptResource,
segmentRunId: string,
readerRevisionId: string,
ruleRevisionId: string,
};
export type ResumeRefusal = 'session-missing' | 'other-agent' | 'other-driver' | 'other-context' | 'other-workspace';
export type RetainedPageResource = {
readonly id: string,
readonly agentId: string,
readonly expiresAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type RewriteSupport = 'without_approval' | 'needs_approval';
export type RootFolder = 'project' | 'accounts' | 'session-skills' | 'driver-stdio' | 'sharing-secrets' | 'integration-credentials' | 'sharing-tunnels' | 'temporary' | 'process-output' | 'uploads';
export type RootFolderExemption = 'command-file-system' | 'user-named-file' | 'gateway-binary' | 'host-secret-file' | 'host-account-folder';
export type RuleProposalResource = {
readonly projectId: string,
readonly shellRequestId: string | null,
readonly program: string,
readonly operation: string,
readonly status: ProposalStatus,
readonly currentRevision: number,
readonly project?: ProjectResource,
readonly revisions: RuleProposalRevisionResource[],
readonly shellRequest?: ShellRequestResource,
authorType: string,
authorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
scopeType: string,
scopeOwner: string,
scopeVersion: string,
};
export type RuleProposalRevisionResource = {
readonly id: string,
readonly ruleProposalId: string,
readonly revision: number,
readonly evidence: string,
readonly createdAt: string,
readonly proposal?: RuleProposalResource,
readonly readerProofs: ReaderProofResource[],
readonly ruleRevision?: RuleRevisionResource,
authorType: string,
authorId: string,
};
export type RuleRevisionResource = {
readonly id: string,
readonly projectId: string,
readonly ruleId: string,
readonly revision: number,
readonly ruleProposalRevisionId: string,
readonly approvedAt: string,
readonly outputAssessments: OutputAssessmentResource[],
readonly project?: ProjectResource,
readonly proposalRevision?: RuleProposalRevisionResource,
approverType: string,
approverId: string,
authorType: string,
authorId: string,
scopeType: string,
scopeOwner: string,
scopeVersion: string,
};
export type RunListPage = {
readonly items: RunListItemData[],
title?: string | null,
};
export type RunOrigin = 'host' | 'watched';
export type RunOutcomePage = {
readonly runId: string,
readonly summary?: RunOutcomeSummaryData,
title?: string | null,
};
export type RunOutcomeResource = {
readonly id: string,
readonly result: RunLogicalResult,
readonly source: RunResultSource,
readonly version: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly run?: ProcessRunResource,
};
export type RunPage = {
readonly runId: string,
readonly run?: RunWindowData,
title?: string | null,
};
export type RunResultConflictResource = {
readonly id: string,
readonly keptResult: RunLogicalResult,
readonly offeredResult: RunLogicalResult,
readonly createdAt: string | null,
readonly run?: ProcessRunResource,
};
export type RunningCommandData = {
readonly agentId: string,
readonly line: string | null,
readonly isRunning: boolean,
readonly changedAt: string,
};
export type RunningToolStep = 'start' | 'finish' | 'clear';
export type ScopeOutput = 'everywhere' | 'resolved' | 'ambiguous' | 'unknown';
export type ScoreTier = 500 | 400 | 300 | 200 | 100;
export type SearchRequestType = 'fresh' | 'continuation' | 'discovery';
export type SearchStatus = 'complete' | 'more' | 'pending' | 'retryable' | 'incomplete' | 'no_sources' | 'restart' | 'unknown_scope' | 'ambiguous_scope' | 'result_too_large';
export type SearchSurface = 'agent_tool' | 'palette';
export type Section = {
readonly number: number,
readonly level: number,
readonly heading: string | null,
readonly firstLine: number,
readonly lastLine: number,
};
export type SegmentRunResource = {
readonly processRunId: string,
readonly syntaxNode: number,
readonly attempt: number,
readonly operation: string,
readonly pid: number | null,
readonly host: string | null,
readonly endType: SegmentEndType,
readonly endCode: number,
readonly endReason: string | null,
readonly streamsDrained: boolean,
readonly skipReason: string,
readonly stopReason: string,
readonly assessments: OutputAssessmentResource[],
readonly chunks: OutputChunkResource[],
readonly evidenceReads: EvidenceReadResource[],
readonly latestAssessment?: OutputAssessmentResource,
readonly parentSegmentRun?: SegmentRunResource,
readonly positions: ReaderPositionResource[],
readonly resultReceipts: ResultReceiptResource[],
readonly run?: ProcessRunResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
lifecycle: LifecycleStatus,
captureState: CaptureStatus,
startedAt: string | null,
endedAt: string | null,
};
export type ServiceListLabel = {
readonly engine: string,
readonly agents: string,
readonly updating: string,
readonly missing: string,
readonly down: string,
readonly running: string,
};
export type SessionActivityStatus = 'stopped' | 'starting' | 'working' | 'idle' | 'stopping' | 'interrupting' | 'failed' | 'refused' | 'waiting-for-sign-in' | 'unknown' | 'retired';
export type SessionDriverResource = {
readonly id: string,
readonly sessionId: string,
readonly generation: string,
readonly lifecycle: DriverLifecycle,
readonly resumeId: string | null,
readonly activeTurnId: string | null,
readonly idleSince: string | null,
readonly idleDueAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly session?: AgentSessionResource,
};
export type SessionEndReason = 'exit' | 'clear' | 'logout' | 'other';
export type SessionPolicyResource = {
readonly id: string,
readonly profileKey: string | null,
readonly startRevision: number | null,
readonly scratchIdentity: string | null,
readonly workspaceGeneration: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly session?: AgentSessionResource,
};
export type SessionProjectResource = {
projectId: string,
mode: WorkspaceMode,
readonly id: string,
readonly sessionId: string,
readonly folderId: string,
readonly isMain: boolean,
readonly worktree: string | null,
readonly admittedAt: string | null,
readonly releasedAt: string | null,
readonly startCommit: string | null,
readonly startBranch: string | null,
readonly createdAt: string,
readonly project?: ProjectResource,
readonly session?: AgentSessionResource,
};
export type SessionStatus = 'active' | 'ended';
export type SessionSwitchResource = {
readonly id: string,
readonly sessionId: string,
readonly accountId: string,
readonly driver: string,
readonly model: string,
readonly effort: string,
readonly account?: AccountResource,
readonly session?: AgentSessionResource,
};
export type SessionTokenResource = {
readonly id: string,
readonly agentSessionId: string,
readonly revokedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly session?: AgentSessionResource,
};
export type SessionTurnResource = {
readonly id: string,
readonly sessionId: string,
readonly runtimeGeneration: number,
readonly folderGeneration: number | null,
readonly containerName: string,
readonly containerId: string | null,
readonly liveSessionClaim: string | null,
readonly status: SessionTurnStatus,
readonly prompt: string,
readonly promptAcceptedAt: string | null,
readonly replyInboxId: string | null,
readonly thinkingText: string,
readonly thinkingRevision: number,
readonly isThinkingTruncated: boolean,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly killingRestart?: AgentRestartResource,
readonly originReceipts: TurnOriginReceiptResource[],
readonly session?: AgentSessionResource,
};
export type SessionTurnStatus = 'reserved' | 'running' | 'exited' | 'failed' | 'outcome-unknown';
export type SettingItemView = {
readonly key: string,
readonly label: string,
readonly description: string | null,
readonly text: string | null,
readonly isEditable: boolean,
readonly editor: string,
readonly options: StringChoiceOptionData[],
readonly isChanged: boolean,
};
export type SettingsGroupView = {
readonly owner: string,
readonly revision: number,
readonly key: string,
readonly label: string,
readonly description: string | null,
readonly isSwitched: boolean,
readonly isOn: boolean,
readonly items: SettingItemView[],
};
export type SettingsPage = {
openedRequestId: string | null,
unavailableLabel: string,
saveForm: FormData,
switchForm: FormData,
resetForm: FormData,
serviceLabels: ServiceListLabel,
factoryReset: FactoryResetText | null,
machineCapacity: MachineCapacity | null,
readonly section: string,
readonly serviceGroup: ServiceGroup,
readonly service: string,
readonly serviceLog?: ServiceLogData | null,
readonly isSetupRequired: boolean,
readonly groups: SettingsGroupView[],
readonly serviceSummary: ServiceSummaryData | null,
readonly serviceItems: ServicesPageData | null,
readonly requestLog: RequestLogPageData | null,
readonly requestLogFilters: RequestLogPageInput | null,
readonly olderRequests: OlderRequestsData | null,
readonly openedRequest?: RequestLogEntryData | null,
readonly factoryResetPending: boolean | null,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type SettingsRecordResource = {
readonly id: string,
readonly owner: string,
readonly revision: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type SetupActionData = {
readonly label: string,
readonly choice: string | null,
};
export type SetupDriverChoiceData = {
readonly driver: string,
readonly title: string,
readonly line: string,
};
export type SetupHeaderData = {
readonly title: string,
readonly stage: number | null,
readonly stageCount: number,
};
export type SetupStepLayoutData = {
readonly title: string,
readonly line: string,
readonly back?: SetupActionData,
readonly primary?: SetupActionData,
readonly options: SetupOptionData[],
readonly isCentred: boolean,
readonly isWide: boolean,
};
export type ShareAuditPage = {
audit: ShareAuditData,
target: SharePageTargetData,
controls: ShareControlsSectionData,
runtime: ShareRuntimeData,
tab: string,
title?: string | null,
};
export type ShareAuditResource = {
readonly id: string,
readonly shareId: string | null,
readonly type: ShareAuditType,
readonly actorType: string,
readonly actorId: string,
readonly reasonCode: string | null,
readonly createdAt: string,
readonly share?: ShareResource,
};
export type ShareDetailsPage = {
details: ShareDetailsView,
target: SharePageTargetData,
controls: ShareControlsSectionData,
runtime: ShareRuntimeData,
tab: string,
title?: string | null,
};
export type ShareDetailsView = {
readonly state: string,
readonly recordType: string,
readonly gateway: string | null,
readonly expires: string,
readonly members: ShareMemberData[],
};
export type ShareGatewayConfigurationResource = {
readonly id: string,
readonly gatewayKey: string,
readonly configurationVersion: number,
readonly isDefault: boolean,
readonly disabledAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly endpoints: ShareGatewayEndpointResource[],
readonly liveShares: ShareResource[],
readonly openShares: ShareResource[],
readonly runningEndpoints: ShareGatewayEndpointResource[],
readonly shareGatewayOperations: ShareGatewayOperationResource[],
readonly sharePreviews: SharePreviewResource[],
readonly shares: ShareResource[],
readonly sharesAwaitingGateway: ShareResource[],
readonly unfinishedOpens: ShareGatewayOperationResource[],
};
export type ShareGatewayEndpointResource = {
readonly id: string,
readonly shareGatewayConfigurationId: string,
readonly endpointVersion: number,
readonly publicOrigin: string,
readonly status: GatewayEndpointStatus,
readonly lastHealthAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly shareGatewayConfiguration?: ShareGatewayConfigurationResource,
};
export type ShareGatewayOperationResource = {
readonly shareGatewayConfigurationId: string,
readonly configurationVersion: number,
readonly shareGatewayEndpointId: string | null,
readonly endpointVersion: number | null,
readonly type: GatewayOperationType,
readonly leaseEndsAt: string | null,
readonly outcomeCode: GatewayOutcome | null,
readonly shareGatewayConfiguration?: ShareGatewayConfigurationResource,
readonly shareGatewayEndpoint?: ShareGatewayEndpointResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ShareInstallationResource = {
readonly id: string,
readonly name: string,
readonly runLeaseEndsAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ShareList = {
readonly items: ShareListItemData[],
readonly after: string | null,
};
export type ShareMemberResource = {
readonly shareId: string,
readonly scopeVersion: number,
readonly sourceType: string,
readonly sourceId: string,
readonly targetType: string,
readonly targetId: string,
readonly invalidatedAt: string | null,
readonly share?: ShareResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type SharePageTargetData = {
readonly id: string,
readonly number: number,
readonly isProposal: boolean,
readonly status: ShareStatus,
readonly recordType: string,
readonly tabs: ChildPageTabData[],
};
export type SharePreviewPage = {
readonly preview: SharePreviewData,
title?: string | null,
};
export type SharePreviewResource = {
readonly rootType: string,
readonly rootId: string,
readonly shareGatewayConfigurationId: string,
readonly configurationVersion: number,
readonly digest: string,
readonly expiresAt: string,
readonly consumedAt: string | null,
readonly shareGatewayConfiguration?: ShareGatewayConfigurationResource,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ShareResource = {
readonly projectId: string | null,
readonly status: ShareStatus,
readonly rootType: string,
readonly rootId: string,
readonly requesterType: string | null,
readonly requesterId: string | null,
readonly shareGatewayConfigurationId: string | null,
readonly configurationVersion: number | null,
readonly scopeVersion: number,
readonly expiresAt: string,
readonly terminalAt: string | null,
readonly prunedAllowedReads: number,
readonly prunedRefusedReads: number,
readonly prunedLifecycleRecords: number,
readonly lastPrunedAt: string | null,
readonly audits: ShareAuditResource[],
readonly auditsPastRetention: ShareAuditResource[],
readonly enabledShareGatewayConfiguration?: ShareGatewayConfigurationResource,
readonly members: ShareMemberResource[],
readonly numberGroup?: NumberGroupResource,
readonly project?: ProjectResource,
readonly shareGatewayConfiguration?: ShareGatewayConfigurationResource,
numberGroupId: string,
number: number,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type SharesPage = {
readonly filters: ShareFiltersData,
readonly shares: ShareList,
title?: string | null,
};
export type ShellCommandClassificationResource = {
readonly projectId: string,
readonly program: string,
readonly group: ShellCommandGroup,
readonly reader: ReaderDefinition | null,
readonly project?: ProjectResource,
actorType: string,
actorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ShellCommandGroup = 'tool' | 'script' | 'test' | 'check' | 'build';
export type ShellReceiptResource = {
readonly id: string,
readonly contractMajor: number,
readonly requestKey: string,
readonly command: string,
readonly fingerprint: string,
readonly status: ReceiptStatus,
readonly refusalCode: string | null,
readonly refusalMessage: string | null,
readonly repliesUntil: string,
readonly refusesUntil: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly target: string | null,
authorType: string,
authorId: string,
};
export type ShellRequestPage = {
readonly requestId: string,
readonly detail: RequestWindowData,
title?: string | null,
};
export type ShellRequestResource = {
readonly projectId: string,
readonly operation: string,
readonly sourceExcerpt: string,
readonly sourceLine: string,
readonly workingFolder: string,
readonly pauseReason: RequestPauseReason,
readonly status: RequestStatus,
readonly consumedSamplingPermitsNewestFirst: EvidencePermitResource[],
readonly evidencePermits: EvidencePermitResource[],
readonly project?: ProjectResource,
readonly proposalRevisions: RuleProposalRevisionResource[],
readonly readerProofs: ReaderProofResource[],
readonly readerRevisions: ReaderRevisionResource[],
readonly ruleProposal?: RuleProposalResource,
readonly ruleProposals: RuleProposalResource[],
readonly sampledSegments: SegmentRunResource[],
actorType: string,
actorId: string,
id: string,
createdAt: string | null,
updatedAt: string | null,
};
export type ShellRequestsPage = {
readonly search: string | null,
readonly status: RequestStatus | null,
readonly sort: RequestSort,
readonly requests: RequestList,
readonly ruleItems: ClassificationRuleListItemData[],
readonly bundles: BundleListSectionData,
title?: string | null,
};
export type SignInAttemptResource = {
readonly id: string,
readonly driver: string,
readonly method: SignInMethod,
readonly accountId: string | null,
readonly status: SignInStatus,
readonly address: string | null,
readonly code: string | null,
readonly refusal: string | null,
readonly expiresAt: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type SignInCodeDirection = 'paste-back' | 'outgoing';
export type SimpleReply = 'delegate' | 'allow';
export type SkillAccess = 'none' | 'access' | 'mandatory';
export type SkillGenerationResource = {
readonly id: string,
readonly status: GenerationStatus,
readonly entries: GeneratedSkillData[],
readonly errorReason: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type SkillItem = {
readonly key: string,
readonly description: string,
readonly source: string,
readonly profileCount: number,
readonly isOn: boolean,
readonly isAlwaysOn: boolean,
};
export type SkillOrigin = 'shipped' | 'stored';
export type SkillPageTargetData = {
reader: ReaderPage,
readonly skill: SkillItem,
readonly frontMatter: string,
readonly bodyHtml: string,
readonly profiles: SkillProfileAccess[],
};
export type SkillProfileAccess = {
readonly profileKey: string,
readonly profileLabel: string,
readonly access: SkillAccess,
};
export type SkillReadEntryResource = {
readonly id: string,
readonly agentId: string,
readonly skillKey: string,
readonly evidence: ReadEvidence,
readonly readAt: string,
readonly session?: AgentSessionResource,
};
export type SkillRequestResource = {
readonly id: string,
readonly skillId: string,
readonly skillRevisionId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly revision?: SkillRevisionResource,
readonly skill?: SkillResource,
actorType: string,
actorId: string,
};
export type SkillResource = {
readonly id: string,
readonly key: string,
readonly ownerType: string,
readonly ownerId: string,
readonly environment: string | null,
readonly retiredAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly currentRevision?: SkillRevisionResource,
readonly numberGroup?: NumberGroupResource,
readonly requests: SkillRequestResource[],
readonly revisions: SkillRevisionResource[],
numberGroupId: string,
number: number,
};
export type SkillRevisionResource = {
readonly id: string,
readonly skillId: string,
readonly revision: number,
readonly name: string,
readonly description: string,
readonly conditionVersion: number,
readonly sourceKey: string | null,
readonly createdAt: string,
readonly skill?: SkillResource,
authorType: string,
authorId: string,
};
export type SkillShowPage = {
target: SkillPageTargetData,
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type SkillStateFilter = '' | 'on' | 'off';
export type SkillSwitch = 'on' | 'off';
export type SkillsIndexPage = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type SkillsPageLayout = {
results: ListResultsData,
frame: ListFrameData,
filters: ListFiltersData,
selectedKey: string | null,
title?: string | null,
};
export type StackMeasurementLogResource = {
readonly id: string,
readonly stackId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly frameTimes: EngineFrameTimeResource[],
};
export type StackMoment = 'onEnter' | 'onResume' | 'onExit' | 'onWorkAccepted';
export type StackStatus = 'active' | 'closed';
export type StartAccountData = {
readonly startAccountId: string | null,
readonly startAccountLabel: string | null,
readonly hasStartDefault: boolean,
};
export type StartPreflightRefusal = 'driver-not-containable' | 'no-host';
export type StartRefusalType = 'model-required' | 'default-unavailable' | 'driver-required' | 'driver-unsupported' | 'account-container-unsupported' | 'capability-unsupported' | 'context-failed' | 'container-unavailable' | 'image-unverified';
export type StartRemedyType = 'choose-model' | 'choose-driver' | 'choose-account' | 'review-configuration' | 'retry-start' | 'connect-host' | 'start-new-session' | 'choose-session' | 'operator-instruction';
export type StartUnavailableReason = 'no-account' | 'needs-sign-in' | 'maintenance' | 'chosen-account-missing' | 'chosen-account-changed';
export type StartableProfileData = {
readonly key: string,
readonly label: string,
readonly description: string,
readonly driverDefaults?: ProfileDriverDefaultSet,
};
export type StateEventStage = 'collection' | 'effects';
export type StopConditionResultResource = {
readonly id: string,
readonly stopVerificationId: string,
readonly conditionKey: string,
readonly status: StopConditionResultType,
readonly startedAt: string,
readonly endedAt: string | null,
readonly exitCode: number | null,
readonly signal: string | null,
readonly summary: string,
readonly output: string | null,
readonly isTruncated: boolean,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly attempt?: StopVerificationResource,
};
export type StopConditionResultType = 'passed' | 'failed' | 'timed_out' | 'failed_to_start' | 'cancelled' | 'unknown' | 'not_run';
export type StopPreparationStatus = 'preparing' | 'final_checks' | 'return_to_actor' | 'held';
export type StopVerificationResource = {
readonly id: string,
readonly agentId: string,
readonly workspaceGeneration: number,
readonly status: StopVerificationStatus,
readonly certifiedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly results: StopConditionResultResource[],
};
export type StopVerificationStatus = 'pending' | 'passed' | 'failed' | 'unresolved';
export type TextExcerpt = {
readonly text: string,
readonly firstLine: number,
readonly lastLine: number,
readonly nextLine: number | null,
};
export type TextSectionPage = {
readonly items: Section[],
readonly nextAfterSection: number | null,
};
export type TextSelection = {
readonly section: string | null,
readonly firstLine: number | null,
readonly lastLine: number | null,
readonly bullets: boolean,
readonly words: string | null,
readonly all: boolean,
};
export type TextVersionSummary = {
readonly id: string,
readonly label: string,
readonly lineCount: number,
};
export type Tone = 'neutral' | 'good' | 'warn' | 'danger' | 'note' | 'muted';
export type ToolAllowance = 'allow_decision' | 'no_decision';
export type ToolOutcome = 'succeeded' | 'failed' | 'cancelled' | 'unknown';
export type TransactionIsolation = 'read committed' | 'repeatable read';
export type TransportProfileType = 'mcp' | 'cli';
export type TurnAdmission = 'admitted' | 'busy' | 'closed';
export type TurnFailureCategory = 'provider_refused' | 'provider_failed' | 'driver_lost' | 'timed_out' | 'outcome_unknown' | 'start_refused';
export type TurnOriginReceiptResource = {
readonly id: string,
readonly originKey: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly turn?: SessionTurnResource,
};
export type TurnStage = 'driver ready' | 'reply delivered' | 'reply unrouted';
export type TurnStatus = 'idle' | 'starting' | 'working' | 'failed';
export type TurnThinkingStatus = 'active' | 'completed' | 'interrupted';
export type TypeShape = 'named' | 'union' | 'intersection';
export type UploadResource = {
readonly id: string,
readonly messageId: string | null,
readonly name: string,
readonly mimeType: string,
readonly size: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
readonly message?: MessageResource,
actorType: string,
actorId: string,
};
export type UserPresenceResource = {
readonly id: string,
readonly lastHeartbeatAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type WaitPolicy = 'foreground' | 'timed';
export type WorkAdmission = 'run_by_journal' | 'held_for_terminal';
export type WorkspaceMode = 'direct' | 'worktree';
