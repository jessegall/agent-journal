import { GatewayOperationType, GatewayOutcome, ShareAuditType, ShareStatus, GatewayEndpointStatus, ShareMemberData, ShareListItemData, GatewayRevisionData, GatewayConfigureSectionData, ShareFiltersData, SharePreviewData, ShareControlsSectionData, ShareRuntimeData, ShareAuditData } from '../sharing';
import { RequestPauseReason, RequestStatus, ClassificationStatus, EvidenceSource, ProposalStatus, ResultOutcome, OutputStream, PositionPurpose, InterpretationStatus, RunLogicalResult, RunResultSource, LifecycleStatus, SegmentEndType, CaptureStatus, RunMode, ShellDialect, RunRequestIntent, RunOutcomeSummaryData, RequestWindowData, RequestSort, RequestList, ClassificationRuleListItemData, BundleListSectionData, RunListItemData, RunWindowData } from '../processes';
import { RepositoryImportData } from '../connections';
import { SignInMethod, SignInStatus, SignInReceiptData, AccountSummaryData, AccountListData, CommandFolder } from '../accounts';
import { StringChoiceOptionData, ServiceGroup, ServicesPageData, RequestLogPageData, RequestLogPageInput, RequestLogEntryData } from '../settings';
import { RecordMenuTargetData } from '../shell';
import { SetupOptionData } from '../setups';
import { ProfileScriptData, FlowGraphData, ProfileRunStatus, StepStatus } from '../scripts';
import { LoginInput } from '../web';
export type AccessRuleType = 'explicit_denial' | 'protected_path' | 'unclassified' | 'operation_grant' | 'scope_grant' | 'not_granted';
export type AccessType = 'read' | 'search' | 'create' | 'edit' | 'delete' | 'execute' | 'test' | 'build' | 'network' | 'publish' | 'delegate' | 'admin' | 'inspect_agent_cleanup' | 'create_agent_cleanup' | 'change_agent_cleanup' | 'run_agent_cleanup' | 'control_agent_terminal' | 'configure_agent_dispatch' | 'take_assignment' | 'administer_documents' | 'read_all_messages' | 'administer_messages' | 'configure_agent_start' | 'administer_profiles' | 'request_share' | 'create_shares' | 'edit_shares' | 'configure_processes' | 'administer_processes' | 'verify_restored_output' | 'create_skills' | 'edit_skills' | 'start_task_run' | 'change_task_run';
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
export type AccountPageTargetData = {
rename: FormData,
readonly account: AccountSummaryData,
readonly startAccountId: string | null,
readonly startAccountLabel: string | null,
readonly hasStartDefault: boolean,
};
export type AccountRenewalPage = {
renewed: string,
addForm: AccountListData,
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
layout: ListPageLayoutData,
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
};
export type AccountShowPage = {
target: AccountPageTargetData,
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type AccountsIndexPage = {
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type AccountsNewPage = {
addForm: AccountListData,
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type AccountsPageLayout = {
signInReceipt: SignInReceiptData | null,
readonly back: string | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type ActionMethod = 'GET' | 'POST' | 'PATCH' | 'DELETE';
export type ActivityEntryResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
readonly projectId: string | null,
readonly level: ActivityLevel,
readonly type: ActivityType,
readonly subject: string,
readonly occurredAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ActivityLevel = 1 | 2 | 3;
export type ActivityType = 'read' | 'ran' | 'edited' | 'posted' | 'narrated';
export type AgentAction = 'stop';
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
facts: AgentRunFacts,
target: AgentPageTargetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type AgentListFilter = '' | 'all';
export type AgentPageTargetData = {
readonly id: string,
readonly name: string,
readonly isRetired: boolean,
readonly liveSessionId: string | null,
readonly actions: PageActionSetData,
readonly tabs: ChildPageTabData[],
};
export type AgentPresence = 'working' | 'idle' | 'retired';
export type AgentProjectResource = {
readonly id: string,
readonly agentId: string,
readonly projectId: string,
readonly mode: WorkspaceMode,
readonly isMain: boolean,
readonly createdAt: string,
};
export type AgentResource = {
readonly id: string,
readonly name: string,
readonly projectId: string | null,
readonly profileKey: string,
readonly workspaceMode: WorkspaceMode | null,
readonly workspaceRevision: number,
readonly projectRevision: number,
readonly retiredAt: string | null,
readonly runtimeGeneration: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
};
export type AgentRunFacts = {
readonly id: string,
readonly name: string,
readonly sessionId: string | null,
readonly sessionDriver: string | null,
readonly sessionDriverLabel: string | null,
readonly sessionModel: string | null,
readonly sessionEffort: string | null,
readonly project: string,
readonly profileKey: string,
readonly startedBy: string | null,
readonly createdAt: string | null,
readonly lastWorkedAt: string | null,
};
export type AgentRunningToolResource = {
readonly id: string,
readonly agentId: string,
readonly line: string | null,
readonly isRunning: boolean,
readonly changedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
readonly id: string,
readonly agentId: string,
readonly driverKey: string,
readonly accountId: string,
readonly model: string,
readonly effort: string,
readonly profileKey: string,
readonly profileRevision: number,
readonly turnFailure: string | null,
readonly skillGenerationId: string | null,
readonly turnStatus: TurnStatus,
readonly status: SessionStatus,
readonly endedAt: string | null,
readonly departureRequestedAt: string | null,
readonly lastHeartbeatAt: string | null,
readonly gitObservedAt: string | null,
readonly startCommit: string | null,
readonly startBranch: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type AgentSessionsPage = {
sessionItems: AgentSessionListItemData[],
target: AgentPageTargetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type AgentSheetData = {
readonly key: string,
readonly label: string,
readonly component: PageComponentData,
};
export type AgentStackRecordResource = {
readonly id: string,
readonly agentId: string,
readonly version: number,
readonly status: StackStatus,
readonly hasTickingFrames: boolean,
readonly closedAt: string | null,
readonly heldAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type AgentStartChoiceResource = {
readonly id: string,
readonly agentId: string,
readonly driver: string,
readonly model: string,
readonly accountId: string | null,
readonly accountRevision: number | null,
readonly effort: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type AgentStopResource = {
readonly id: string,
readonly agentId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type AgentSubagentsPage = {
subagentItems: ListPageItemData[],
target: AgentPageTargetData,
tab: string,
tabComponent: PageComponentData,
sheet: AgentSheetData | null,
layout: ListPageLayoutData,
title?: string | null,
};
export type AgentToolCallResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
readonly tool: string,
readonly arguments: string,
readonly result: string,
readonly outcome: string,
readonly milliseconds: number,
readonly createdAt: string,
readonly updatedAt: string,
};
export type AgentsIndexPage = {
layout: ListPageLayoutData,
title?: string | null,
};
export type AgentsPageLayout = {
layout: ListPageLayoutData,
title?: string | null,
};
export type Alignment = 'start' | 'center' | 'end' | 'between';
export type AssignmentData = {
readonly type: string,
readonly id: string,
readonly name: string,
readonly reference: string,
};
export type AssignmentOutcomeType = 'changed' | 'unchanged' | 'skipped_finished';
export type AssignmentReason = 'assigned' | 'reassigned' | 'unassigned' | 'retired' | 'project_changed';
export type AttributeMatch = 'exact' | 'implementing';
export type AutoAssignmentOutcomeType = 'assigned' | 'unchanged' | 'full' | 'no_candidate' | 'unavailable' | 'off';
export type AutoAssignmentResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
readonly assignableType: string,
readonly isEnabled: boolean,
readonly size: number,
readonly configurationRevision: number,
readonly lastServedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type AutoAssignmentStatus = 'off' | 'inactive' | 'domain_unavailable' | 'pool_unavailable' | 'too_large' | 'full' | 'over_capacity' | 'ready' | 'invalid';
export type BuiltinCommand = 'cd' | 'pwd' | 'true' | ':' | 'false' | 'export' | 'unset' | 'echo' | 'printf';
export type CandidatesInputType = 'none' | 'target' | 'record_ids';
export type CandidatesMembersType = 'all' | 'ordered';
export type ChildPageTabData = {
readonly key: string,
readonly label: string,
readonly count?: number,
readonly href: string,
};
export type ClassificationRuleResource = {
readonly id: string,
readonly projectId: string,
readonly scopeType: string,
readonly scopeOwner: string,
readonly scopeVersion: string,
readonly ruleId: string,
readonly activeRevisionId: string,
readonly activeRevision: number,
readonly status: ClassificationStatus,
readonly stateReason: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ClaudeTool = 'Bash' | 'Edit' | 'MultiEdit' | 'Write' | 'NotebookEdit' | 'Read' | 'Glob' | 'Grep' | 'LS' | 'WebFetch' | 'WebSearch' | 'TodoWrite' | 'ToolSearch' | 'ListMcpResourcesTool' | 'ReadMcpResourceTool' | 'ReadMcpResourceDirTool' | 'Skill';
export type CodexTool = 'Bash' | 'write_stdin' | 'apply_patch' | 'tool_search' | 'list_mcp_resources' | 'list_mcp_resource_templates' | 'read_mcp_resource';
export type CommandAdmissionStage = 'before_middleware' | 'before_handler';
export type CommandEffectType = 'recovery' | 'state_change' | 'assignment_change';
export type CommandEntry = 'application' | 'host_control' | 'share_gateway' | 'skill_refresh' | 'engine_maintenance' | 'account_maintenance' | 'driver_worker' | 'folder_report' | 'terminal_link' | 'github_handover';
export type CommandOriginStatus = 'eligible' | 'stale' | 'target_unavailable';
export type CommandScopeType = 'all' | 'command' | 'owner';
export type ComparisonOperator = '==' | '!=';
export type ConditionOutcome = 'match' | 'no_match' | 'unavailable';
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
readonly id: string,
readonly skillKey: string,
readonly actorType: string,
readonly actorId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type DisclosureStatus = 'open' | 'closed';
export type DiscoveryProfile = 'agent' | 'writing-subagent' | 'read-only-subagent' | 'script-editor';
export type DispatchSetting = 'journal' | 'native';
export type DraftQuestionData = {
readonly prompt: string,
readonly suggestions: string[],
};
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
export type Emphasis = 'primary' | 'secondary' | 'quiet';
export type EngineFrameTimeResource = {
readonly id: string,
readonly settledAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type EntryType = 'file' | 'folder' | 'link';
export type EvidencePermitResource = {
readonly id: string,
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
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
};
export type ExecutionModeType = 'protected_host' | 'required_container';
export type FactDeliveryStatus = 'pending' | 'claimed' | 'delivered' | 'failed' | 'cancelled';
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
export type GenerationStatus = 'ready' | 'failed' | 'retired';
export type GivenSkill = {
readonly skill: SkillItem,
readonly access: SkillAccess,
};
export type GlobalGroupResource = {
readonly id: string,
readonly name: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type GroupSignal = 'TERM' | 'KILL';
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
};
export type Icon = 'home' | 'speech' | 'plan' | 'todos' | 'rules' | 'docs' | 'activity' | 'accounts' | 'connections' | 'sequence' | 'clock' | 'settings' | 'agents' | 'profiles' | 'skill' | 'folder' | 'github' | 'laptop' | 'file' | 'term' | 'refresh' | 'start' | 'arrow' | 'back' | 'plus' | 'tick' | 'memory' | 'chip' | 'bolt' | 'minimize' | 'records';
export type InboxMemberResource = {
readonly id: string,
readonly inboxId: string,
readonly actorType: string,
readonly actorId: string,
readonly joinedAt: string,
readonly leftAt: string | null,
};
export type InboxMemberSetResource = {
readonly memberKey: string,
readonly inboxId: string,
};
export type InboxPermission = 'open_inboxes' | 'manage_members' | 'receive_invitations';
export type InboxResource = {
readonly id: string,
readonly name: string | null,
readonly label: string,
readonly forwardsMembers: boolean,
readonly lastMessageNumber: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type InboxScrollScopeData = {
readonly slot: string,
readonly inboxId: string,
readonly binding: string | null,
readonly record: string | null,
readonly token: string,
readonly history: string,
readonly review: string,
readonly before: string,
readonly dock: string,
readonly dockAfter: string,
};
export type InboxScrollScopesData = {
readonly registration: number,
readonly scopes: InboxScrollScopeData[],
readonly terminals: TerminalScrollScopeData[],
};
export type InstallationFaultCode = 'missing' | 'stopped' | 'unhealthy' | 'failed-step';
export type InstallationServiceType = 'service' | 'step';
export type ItemMark = 'locked' | 'busy' | 'done' | 'failed';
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
export type ListPageLayoutData = {
readonly title: string,
readonly total: number,
readonly isBlank: boolean,
readonly items: ListPageItemData[],
readonly selectedKey: string | null,
readonly listHref: string,
readonly actions: PageActionSetData,
readonly views: PageLinkData[],
readonly filters: PageLinkData[],
readonly search?: ListPageSearchData,
readonly pager: ListPagePagerData,
readonly note: string | null,
readonly empty: PageNoticeData,
readonly start?: PageNoticeData,
readonly itemComponent?: PageComponentData,
readonly slotComponent?: PageComponentData,
readonly forms: FormData[],
};
export type ListPagePagerData = {
readonly page: number,
readonly lastPage: number,
readonly parameter: string,
};
export type ListPageSearchData = {
readonly label: string | null,
readonly words: string,
readonly parameter: string,
readonly clears: string[],
readonly noMatch: string,
readonly clearLabel: string,
};
export type ListenerLane = 'in-command-transaction' | 'after-commit' | 'durable';
export type LogicOperator = 'AND' | 'OR' | 'NOT';
export type LoginPage = {
readonly form: LoginInput,
title?: string | null,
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
};
export type MessagePurpose = 'message' | 'reaction';
export type MessageReadEntryResource = {
readonly id: string,
readonly messageId: string,
readonly readerType: string,
readonly readerId: string,
readonly readAt: string,
readonly lastReadAt: string,
};
export type MessageResource = {
readonly id: string,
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
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type MiddlewareStage = 'before_transaction' | 'inside_transaction';
export type ModelTier = 1 | 2 | 3 | 4;
export type ModuleRuleBundleResource = {
readonly id: string,
readonly projectId: string,
readonly module: string,
readonly version: string,
readonly approverType: string,
readonly approverId: string,
readonly approvedAt: string,
};
export type MountType = 'bind' | 'volume' | 'tmpfs';
export type NamedCommand = {
readonly key: string,
readonly executable: string,
readonly arguments: string[],
readonly folder: CommandFolder,
readonly effects: AccessType[],
readonly timeoutSeconds: number,
type: ScriptOperandType,
};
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
};
export type NotificationDestination = {
readonly key: string,
readonly id: string,
readonly url: string,
readonly projectId: string | null,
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
readonly createdAt: string | null,
};
export type NotificationReceiptResource = {
readonly id: string,
readonly occurrenceId: string,
readonly sequence: number,
readonly readAt: string | null,
readonly hiddenAt: string | null,
readonly createdAt: string | null,
};
export type NotificationScopeResource = {
readonly id: string,
readonly scopeKey: string,
readonly recipientType: string,
readonly recipientId: string,
readonly nextSequence: number,
readonly mutationVersion: number,
readonly unreadCount: number,
readonly markAllThrough: number | null,
readonly markAllAfter: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
};
export type OfflineReplyMode = 'neutral' | 'refuse';
export type OutputAssessmentResource = {
readonly id: string,
readonly projectId: string | null,
readonly segmentRunId: string,
readonly readerRevisionId: string,
readonly ruleRevisionId: string,
readonly interpretation: InterpretationStatus,
readonly outcome: ResultOutcome,
readonly createdAt: string,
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
};
export type PageActionData = {
readonly label: string,
readonly icon: Icon | null,
readonly href: string | null,
readonly dialog: string | null,
readonly options: PageActionData[],
readonly isDrafted: boolean,
readonly optionsLabel: string | null,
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
export type PageData = 'update' | 'services' | 'requestLog' | 'toolCalls' | 'signInReceipt' | 'tests';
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
readonly actorType: string,
readonly actorId: string,
readonly originType: string,
readonly originId: string,
readonly requestsAttention: boolean,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type PermissionRevocationResource = {
readonly id: string,
readonly permissionSource: string,
readonly revokedByType: string,
readonly revokedById: string,
readonly revokedAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type Permissions = 'shared' | 'owner-only' | 'open' | 'pass-through';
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
};
export type ProcessRunResource = {
readonly id: string,
readonly mode: RunMode,
readonly origin: RunOrigin,
readonly watchedAcceptedAt: string | null,
readonly projectId: string | null,
readonly actorType: string | null,
readonly actorId: string | null,
readonly dialect: ShellDialect,
readonly registryRevision: string,
readonly policyRevision: string,
readonly lifecycle: LifecycleStatus,
readonly captureState: CaptureStatus,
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
readonly startedAt: string | null,
readonly stopRequestedAt: string | null,
readonly endedAt: string | null,
readonly requestIntent: RunRequestIntent,
readonly responsibleType: string | null,
readonly responsibleId: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProfileAudience = 'anyone' | 'owner' | 'coordinator' | 'writable';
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
};
export type ProfileDraftRevisionResource = {
readonly id: string,
readonly profileKey: string,
readonly revision: number,
readonly authorType: string,
readonly authorId: string,
readonly createdAt: string,
};
export type ProfileDriverChoice = {
readonly key: string,
readonly label: string,
readonly models: string[],
readonly efforts: string[],
};
export type ProfileDriverDefault = {
readonly driver: string,
readonly model: string | null,
readonly effort: string | null,
};
export type ProfileDriverDefaults = {
readonly drivers: ProfileDriverDefault[],
};
export type ProfileDriverPreference = {
readonly driver: string | null,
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
readonly rules?: ProfileRuleGroups,
readonly script: string | null,
};
export type ProfileResource = {
readonly key: string,
readonly label: string,
readonly description: string,
readonly driverDefaults?: ProfileDriverDefaults,
};
export type ProfileRevisionResource = {
readonly id: string,
readonly profileId: string,
readonly revision: number,
readonly instructions: string | null,
readonly preferredTier: ModelTier,
readonly messageWork: ReaderAction | null,
readonly authorType: string,
readonly authorId: string,
readonly createdAt: string,
readonly label: string | null,
readonly description: string | null,
};
export type ProfileRevisionRetirementResource = {
readonly id: string,
readonly profileKey: string,
readonly profileRevision: number,
readonly retiredAt: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProfileRule = {
readonly number: number,
readonly text: string,
};
export type ProfileRuleGroup = {
readonly label: string,
readonly rules: ProfileRule[],
};
export type ProfileRuleGroups = {
readonly groups: ProfileRuleGroup[],
readonly isRead: boolean,
};
export type ProfileRunResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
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
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProfileScriptPage = {
checkForm: FormData,
editForm: FormData,
saveForm: FormData,
testForm: FormData,
saveTemplateForm: FormData,
loadTemplateForm: FormData,
texts: Record<string, string>,
inboxScrollScopes?: InboxScrollScopesData,
editorPanels: PagePanelData[],
readonly profile: string,
readonly script?: ProfileScriptData,
readonly examples?: import("@generated/types/core").ScriptExample[],
readonly templates?: ScriptTemplateChoices,
readonly tests: ScriptTestPanelData,
title?: string | null,
};
export type ProfileSettingsData = {
readonly label: string,
readonly description: string,
readonly defaults: ProfileDriverDefaults,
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
skills?: ProfileSkills,
editor?: ProfileSettingsEditorData,
layout: ListPageLayoutData,
title?: string | null,
};
export type ProfileSkillChange = {
readonly skill: string,
readonly expected: SkillAccess,
readonly access: SkillAccess,
};
export type ProfileSkillResource = {
readonly id: string,
readonly profileId: string,
readonly skillKey: string,
readonly access: SkillAccess,
readonly actorType: string,
readonly actorId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProfileSkills = {
readonly given: GivenSkill[],
readonly addable: SkillItem[],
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
readonly page: number,
readonly lastPage: number,
};
export type ProjectChoiceData = {
readonly id: string,
readonly label: string,
readonly isReady: boolean,
readonly allowsWorktrees: boolean,
readonly item: ListPageItemData,
};
export type ProjectData = {
readonly id: string,
readonly key: string,
readonly label: string,
};
export type ProjectExportAttemptData = {
readonly id: string,
readonly status: ProjectExportAttemptStatus,
readonly folderName: string | null,
readonly reportedPath: string | null,
readonly hostMachineName: string | null,
readonly expiresAt: string,
};
export type ProjectExportAttemptResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
readonly status: ProjectExportAttemptStatus,
readonly folderName: string | null,
readonly reportedPath: string | null,
readonly hostMachineName: string | null,
readonly expiresAt: string,
readonly createdAt: string,
readonly updatedAt: string,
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
readonly id: string,
readonly projectId: string,
readonly sourceIdentity: string | null,
readonly generation: number,
readonly status: ProjectFolderStatus,
readonly diagnostic: string | null,
readonly allowsDirectWrite: boolean,
readonly writeDiagnostic: string | null,
readonly allowsWorktrees: boolean,
readonly worktreeDiagnostic: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProjectFolderStatus = 'preparing' | 'ready' | 'failed' | 'removed';
export type ProjectPageTargetData = {
readonly project: ProjectData,
readonly assigned: ProjectAgentList,
readonly others: ProjectAgentList,
readonly hasReadyFolder: boolean,
readonly isDisconnectable: boolean,
readonly linkedFolder?: LinkedFolderSection,
readonly isWritable: boolean,
readonly allowsWorktrees: boolean,
readonly worktreeDiagnostic: string | null,
readonly worktrees: ProjectWorktreeList,
};
export type ProjectResource = {
readonly id: string,
readonly key: string,
readonly label: string,
readonly folderName: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProjectSelectionType = 'all' | 'project' | 'none';
export type ProjectShowPage = {
target: ProjectPageTargetData,
readonly projects: ProjectData[],
readonly exportItems: ProjectExportListItemData[],
readonly exportRefusal: string | null,
readonly exportAttempt: ProjectExportAttemptData | null,
readonly githubAccount: RepositoryAccountData,
readonly machineFolders: HostMachineFolderResource[],
layout: ListPageLayoutData,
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
readonly page: number,
readonly lastPage: number,
};
export type ProjectWorktreeResource = {
readonly id: string,
readonly projectId: string,
readonly agentId: string,
readonly folderGeneration: number,
readonly branch: string,
readonly baseCommit: string | null,
readonly relativePath: string,
readonly status: ProjectWorktreeStatus,
readonly diagnostic: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProjectWorktreeStatus = 'preparing' | 'ready' | 'failed' | 'removing' | 'removed';
export type ProjectsIndexPage = {
readonly projects: ProjectData[],
readonly exportItems: ProjectExportListItemData[],
readonly exportRefusal: string | null,
readonly exportAttempt: ProjectExportAttemptData | null,
readonly githubAccount: RepositoryAccountData,
readonly machineFolders: HostMachineFolderResource[],
layout: ListPageLayoutData,
title?: string | null,
};
export type ProjectsPageLayout = {
readonly projects: ProjectData[],
readonly exportItems: ProjectExportListItemData[],
readonly exportRefusal: string | null,
readonly exportAttempt: ProjectExportAttemptData | null,
readonly githubAccount: RepositoryAccountData,
readonly machineFolders: HostMachineFolderResource[],
layout: ListPageLayoutData,
title?: string | null,
};
export type ReadEntitlementType = 'grant' | 'named' | 'resolver';
export type ReadEvidence = 'claude-skill-tool' | 'full-file-read';
export type ReadView = 'summary' | 'context';
export type ReaderAction = 'observe' | 'participate';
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
};
export type ReaderProofResource = {
readonly id: string,
readonly projectId: string,
readonly shellRequestId: string,
readonly readerRevisionId: string,
readonly ruleProposalRevisionId: string,
readonly actorType: string,
readonly actorId: string,
readonly createdAt: string,
};
export type ReaderRevisionResource = {
readonly id: string,
readonly projectId: string,
readonly shellRequestId: string,
readonly declarationRevision: number,
readonly operation: string,
readonly contractLabel: string,
readonly actorType: string,
readonly actorId: string,
readonly createdAt: string,
};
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
};
export type RequestLogEntryResource = {
readonly id: string,
readonly method: string,
readonly path: string,
readonly routeName: string | null,
readonly status: number,
readonly durationMs: number,
readonly queriesRun: number,
readonly modelsLoaded: number,
readonly actorType: string | null,
readonly actorId: string | null,
readonly requestBody: string | null,
readonly isRequestBodyCut: boolean,
readonly responseContentType: string | null,
readonly responseBody: string | null,
readonly isResponseBodyCut: boolean,
readonly createdAt: string,
};
export type ResourceType = 'path' | 'destination' | 'record';
export type RestartFailure = 'session-ended' | 'not-woken';
export type RestartSetting = 'projects' | 'model' | 'effort';
export type RestartStage = 'waiting' | 'stopping' | 'restarted' | 'failed';
export type ResultReceiptResource = {
readonly id: string,
readonly projectId: string | null,
readonly processRunId: string,
readonly segmentRunId: string,
readonly attempt: number,
readonly workFingerprint: string,
readonly ruleRevisionId: string,
readonly readerRevisionId: string,
readonly outputAssessmentId: string,
readonly outcome: ResultOutcome,
readonly publishedAt: string,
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
export type RootFolder = 'project' | 'accounts' | 'session-skills' | 'sharing-secrets' | 'integration-credentials' | 'sharing-tunnels' | 'temporary' | 'process-output' | 'uploads';
export type RootFolderExemption = 'command-file-system' | 'user-named-file' | 'gateway-binary' | 'host-secret-file' | 'host-account-folder';
export type RuleProposalResource = {
readonly id: string,
readonly projectId: string,
readonly scopeType: string,
readonly scopeOwner: string,
readonly scopeVersion: string,
readonly shellRequestId: string | null,
readonly program: string,
readonly operation: string,
readonly status: ProposalStatus,
readonly authorType: string,
readonly authorId: string,
readonly currentRevision: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type RuleProposalRevisionResource = {
readonly id: string,
readonly ruleProposalId: string,
readonly revision: number,
readonly evidence: string,
readonly authorType: string,
readonly authorId: string,
readonly createdAt: string,
};
export type RuleRevisionResource = {
readonly id: string,
readonly projectId: string,
readonly scopeType: string,
readonly scopeOwner: string,
readonly scopeVersion: string,
readonly ruleId: string,
readonly revision: number,
readonly ruleProposalRevisionId: string,
readonly authorType: string,
readonly authorId: string,
readonly approverType: string,
readonly approverId: string,
readonly approvedAt: string,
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
};
export type RunningCommandData = {
readonly agentId: string,
readonly line: string | null,
readonly isRunning: boolean,
readonly changedAt: string,
};
export type ScopeOutput = 'everywhere' | 'resolved' | 'ambiguous' | 'unknown';
export type ScoreTier = 500 | 400 | 300 | 200 | 100;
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
layout: ListPageLayoutData,
title?: string | null,
};
export type ScriptOperandType = 'command' | 'condition' | 'logic' | 'dispatch' | 'text';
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
export type ScriptStageEffect = {
readonly type: ScriptEffectType,
readonly text: string,
readonly inbox: string | null,
};
export type ScriptTemplateChoice = {
readonly key: string,
readonly name: string,
readonly description: string,
};
export type ScriptTemplateChoices = {
readonly saved: ScriptTemplateChoice[],
readonly examples: ScriptTemplateChoice[],
readonly page: number,
readonly hasMore: boolean,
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
layout: ListPageLayoutData,
title?: string | null,
};
export type ScriptTemplatesIndexPage = {
layout: ListPageLayoutData,
title?: string | null,
};
export type ScriptTemplatesPageLayout = {
layout: ListPageLayoutData,
title?: string | null,
};
export type ScriptTestPanelData = {
readonly recordings: Record<string, string[]>,
readonly runs: ScriptTestRunResource[],
readonly hookInputs: Record<string, Record<string, string>>,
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
export type ScriptTestRunResource = {
readonly id: string,
readonly workingVersion: number,
readonly stepCount: number,
readonly source: string,
readonly author: string,
readonly isCancelled: boolean,
readonly scenario: ScriptScenario,
readonly cancelAddress: string,
readonly results: ScriptTestResult[],
readonly flow: FlowGraphData | null,
};
export type ScriptTraceStep = {
readonly node: string,
readonly label: string,
readonly port: string | null,
readonly next: string | null,
readonly effects: ScriptStageEffect[],
};
export type ScrollReadFailureData = {
readonly status: ScrollReadStatus,
readonly requestId: number,
};
export type ScrollReadStatus = 'ready' | 'expired' | 'denied';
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
readonly id: string,
readonly processRunId: string,
readonly syntaxNode: number,
readonly attempt: number,
readonly operation: string,
readonly lifecycle: LifecycleStatus,
readonly startedAt: string | null,
readonly endedAt: string | null,
readonly pid: number | null,
readonly host: string | null,
readonly endType: SegmentEndType,
readonly endCode: number,
readonly endReason: string | null,
readonly streamsDrained: boolean,
readonly skipReason: string,
readonly stopReason: string,
readonly captureState: CaptureStatus,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ServiceListLabels = {
readonly engine: string,
readonly agents: string,
readonly updating: string,
readonly missing: string,
readonly down: string,
readonly running: string,
};
export type SessionActivityStatus = 'stopped' | 'starting' | 'working' | 'idle' | 'stopping' | 'interrupting' | 'failed' | 'refused' | 'waiting-for-sign-in' | 'unknown' | 'retired';
export type SessionEndReason = 'exit' | 'clear' | 'logout' | 'other';
export type SessionPolicyResource = {
readonly id: string,
readonly profileKey: string | null,
readonly profileRevision: number | null,
readonly scratchIdentity: string | null,
readonly workspaceGeneration: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type SessionProjectResource = {
readonly id: string,
readonly sessionId: string,
readonly projectId: string,
readonly folderId: string,
readonly mode: WorkspaceMode,
readonly isMain: boolean,
readonly worktree: string | null,
readonly admittedAt: string | null,
readonly releasedAt: string | null,
readonly startCommit: string | null,
readonly startBranch: string | null,
readonly createdAt: string,
};
export type SessionStatus = 'active' | 'ended';
export type SessionTokenResource = {
readonly id: string,
readonly agentSessionId: string,
readonly revokedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type SessionTurnResource = {
readonly id: string,
readonly runtimeGeneration: number,
readonly folderGeneration: number | null,
readonly containerName: string,
readonly liveSessionClaim: string | null,
readonly status: SessionTurnStatus,
readonly prompt: string,
readonly promptAcceptedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type SessionTurnStatus = 'reserved' | 'running' | 'exited' | 'failed';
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
unavailableLabel: string,
saveForm: FormData,
switchForm: FormData,
resetForm: FormData,
serviceLabels: ServiceListLabels,
readonly section: string,
readonly serviceGroup: ServiceGroup,
readonly service: string,
readonly isSetupRequired: boolean,
readonly groups: SettingsGroupView[],
readonly serviceReports: ServicesPageData[] | null,
readonly requestLog: RequestLogPageData | null,
readonly requestLogFilters: RequestLogPageInput | null,
readonly olderRequests?: RequestLogPageData | null,
readonly openedRequest: RequestLogEntryData | null,
layout: ListPageLayoutData,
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
};
export type ShareGatewayOperationResource = {
readonly id: string,
readonly shareGatewayConfigurationId: string,
readonly configurationVersion: number,
readonly shareGatewayEndpointId: string | null,
readonly endpointVersion: number | null,
readonly type: GatewayOperationType,
readonly leaseEndsAt: string | null,
readonly outcomeCode: GatewayOutcome | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
readonly id: string,
readonly shareId: string,
readonly scopeVersion: number,
readonly sourceType: string,
readonly sourceId: string,
readonly targetType: string,
readonly targetId: string,
readonly invalidatedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
readonly id: string,
readonly rootType: string,
readonly rootId: string,
readonly shareGatewayConfigurationId: string,
readonly configurationVersion: number,
readonly digest: string,
readonly expiresAt: string,
readonly consumedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ShareResource = {
readonly id: string,
readonly projectId: string | null,
readonly numberGroupId: string,
readonly number: number,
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
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type SharesPage = {
readonly filters: ShareFiltersData,
readonly shares: ShareList,
title?: string | null,
};
export type ShellCommandClassificationResource = {
readonly id: string,
readonly projectId: string,
readonly program: string,
readonly group: ShellCommandGroup,
readonly actorType: string,
readonly actorId: string,
readonly reader: undefined | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ShellCommandGroup = 'tool' | 'script' | 'test' | 'check' | 'build';
export type ShellReceiptResource = {
readonly id: string,
readonly authorType: string,
readonly authorId: string,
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
};
export type ShellRequestPage = {
readonly requestId: string,
readonly detail: RequestWindowData,
title?: string | null,
};
export type ShellRequestResource = {
readonly id: string,
readonly projectId: string,
readonly actorType: string,
readonly actorId: string,
readonly operation: string,
readonly sourceExcerpt: string,
readonly sourceLine: string,
readonly workingFolder: string,
readonly pauseReason: RequestPauseReason,
readonly status: RequestStatus,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
};
export type SkillRequestResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
readonly skillId: string,
readonly skillRevisionId: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type SkillResource = {
readonly id: string,
readonly numberGroupId: string,
readonly number: number,
readonly key: string,
readonly ownerType: string,
readonly ownerId: string,
readonly environment: string | null,
readonly retiredAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type SkillRevisionResource = {
readonly id: string,
readonly skillId: string,
readonly revision: number,
readonly name: string,
readonly description: string,
readonly conditionVersion: number,
readonly authorType: string,
readonly authorId: string,
readonly sourceKey: string | null,
readonly createdAt: string,
};
export type SkillShowPage = {
target: SkillPageTargetData,
layout: ListPageLayoutData,
title?: string | null,
};
export type SkillStateFilter = '' | 'on' | 'off';
export type SkillsIndexPage = {
layout: ListPageLayoutData,
title?: string | null,
};
export type SkillsPageLayout = {
layout: ListPageLayoutData,
title?: string | null,
};
export type StackMoment = 'onEnter' | 'onResume' | 'onExit' | 'onWorkAccepted';
export type StackStatus = 'active' | 'closed';
export type StartPreflightRefusal = 'driver-not-containable' | 'no-host';
export type StartRefusalType = 'model-required' | 'default-unavailable' | 'driver-required' | 'driver-unsupported' | 'account-container-unsupported' | 'capability-unsupported' | 'context-failed' | 'container-unavailable' | 'image-unverified';
export type StartRemedyType = 'choose-model' | 'choose-driver' | 'choose-account' | 'review-configuration' | 'retry-start' | 'connect-host' | 'start-new-session' | 'choose-session' | 'operator-instruction';
export type StartUnavailableReason = 'no-account' | 'needs-sign-in' | 'maintenance' | 'chosen-account-missing' | 'chosen-account-changed';
export type StateEventStage = 'collection' | 'effects';
export type StatusActionType = 'retry' | 'switch' | 'check-status' | 'sign-in' | 'dismiss' | 'cancel-start' | 'recheck-switch' | 'stop' | 'interrupt';
export type StopCheckResource = {
readonly id: string,
readonly agentId: string,
readonly workspaceGeneration: number,
readonly status: StopCheckStatus,
readonly certifiedAt: string | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type StopCheckStatus = 'pending' | 'passed' | 'failed' | 'unresolved';
export type StopConditionResultResource = {
readonly id: string,
readonly stopCheckId: string,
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
};
export type StopConditionResultType = 'passed' | 'failed' | 'timed_out' | 'failed_to_start' | 'cancelled' | 'unknown' | 'not_run';
export type StopPreparationStatus = 'preparing' | 'final_checks' | 'return_to_actor' | 'held';
export type TemplateInsertion = 'replace' | 'append';
export type TerminalScrollScopeData = {
readonly slot: string,
readonly runId: string,
readonly token: string,
readonly output: string,
readonly position: string,
readonly status: string,
};
export type TextAnchor = {
readonly versionId: string,
readonly versionLabel: string,
readonly type: TextAnchorType,
readonly sectionNumber: number | null,
readonly firstLine: number,
readonly lastLine: number,
readonly quote: string | null,
readonly startOffset: number | null,
readonly endOffset: number | null,
};
export type TextAnchorType = 'section' | 'lines' | 'quote';
export type TextExcerpt = {
readonly text: string,
readonly firstLine: number,
readonly lastLine: number,
readonly nextLine: number | null,
};
export type TextSections = {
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
export type TurnOriginReceiptResource = {
readonly id: string,
readonly originKey: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type TurnStatus = 'idle' | 'starting' | 'working' | 'failed';
export type TypeShape = 'named' | 'union' | 'intersection';
export type UploadResource = {
readonly id: string,
readonly actorType: string,
readonly actorId: string,
readonly messageId: string | null,
readonly name: string,
readonly mimeType: string,
readonly size: number,
readonly createdAt: string | null,
readonly updatedAt: string | null,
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
