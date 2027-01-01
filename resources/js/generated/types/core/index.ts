export type AccountLimitsData = {
readonly limits: UsageData[],
readonly reportedAt: string,
};
export type AccountLoginFailure = 'wrong_code' | 'expired';
export type AccountLoginResource = {
readonly id: string,
readonly actorId: string,
readonly accountId: string | null,
readonly provider: string,
readonly status: AccountLoginStatus,
readonly challengeUrl: string | null,
readonly challengeCode: string | null,
readonly failure: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly waitsFor: AccountLoginWait | null,
readonly failureType: AccountLoginFailure | null,
};
export type AccountLoginStatus = 'starting' | 'waiting' | 'connected' | 'failed' | 'cancelled';
export type AccountLoginWait = 'docker' | 'image';
export type AccountResource = {
readonly id: string,
readonly actorId: string | null,
readonly ownerActorId: string,
readonly provider: string,
readonly label: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly deliveryMethod: DeliveryMethod | null,
readonly usageWeek: string | null,
readonly usedTokens: number,
readonly subscription: string | null,
readonly usageLimits: UsageLimitData[],
readonly isForEveryone: boolean,
readonly userIds: string[],
readonly providerBusyAt: string | null,
readonly signInRefusedAt: string | null,
readonly isLocal: boolean,
};
export type Action = 'read' | 'write' | 'edit' | 'delete' | 'network' | 'process_control' | 'elevate' | 'version_control' | 'package_install' | 'verification' | 'build';
export type ActivityShare = {
readonly actorId: string,
readonly starts: number,
readonly ownerId: string | null,
readonly machineId: string | null,
};
export type ActorFrameResource = {
readonly id: string,
readonly actorId: string,
readonly parentId: string | null,
readonly depth: number,
readonly type: string,
readonly data: Record<string, any>,
readonly createdAt: string,
readonly updatedAt: string,
readonly parent: ActorFrameResource | null,
};
export type ActorOrigin = {
readonly journalName: string,
readonly isAgent: boolean,
readonly place: undefined | null,
};
export type ActorPresenceResource = {
readonly id: string,
readonly actorId: string,
readonly lastSignAt: string,
readonly isOnline: boolean,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ActorResource = {
readonly id: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly name: string | null,
};
export type AddUserDialog = {
addHref: string,
linkStep: NextStepData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type AddedItemData = {
readonly list: string,
readonly text: string,
};
export type AddedSetup = {
readonly setup: undefined,
readonly domain: string,
};
export type AgentActivity = {
readonly isTurnFree: boolean,
readonly hasOpenRun: boolean,
readonly backgroundCommands: number,
};
export type AgentActivityData = {
readonly items: AgentActivityRowData[],
};
export type AgentActivityResource = {
readonly id: string,
readonly ownerId: string | null,
readonly machineId: string | null,
readonly actorId: string,
readonly intervals: number[],
readonly updatedAt: string,
};
export type AgentActivityRowData = {
readonly key: string,
readonly name: string,
readonly starts: number | null,
};
export type AgentChangesData = {
readonly actorId: string,
readonly name: string,
readonly files: PublishedFileChangeData[],
readonly failure: string | null,
readonly retry: PageActionData | null,
readonly note: string | null,
};
export type AgentContainerItemData = {
readonly container: string,
readonly purpose: string,
readonly isRunning: boolean,
readonly statusLabel: string,
readonly createdAt: string,
readonly logHref: string,
readonly owner: string | null,
};
export type AgentFile = {
readonly path: PublicationPath,
readonly text: string,
readonly mode: PublicationMode,
};
export type AgentPublicationResource = {
readonly id: string,
readonly actorId: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly selectedDigest: string | null,
readonly requestedNumber: number,
readonly deliveryFailure: string | null,
readonly currentDigest: string | null,
readonly newestVersion: PublicationVersionResource[],
};
export type AgentServicesData = {
readonly items: AgentContainerItemData[],
readonly noAgentsTitle: string,
readonly noAgentsText: string,
};
export type AgentSessionResource = {
readonly id: string,
readonly actorId: string,
readonly providerSessionId: string,
readonly accountId: string | null,
readonly driver: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly driverImage: DriverImageData | null,
readonly version: number,
};
export type AgentStarts = {
readonly actorId: string,
readonly starts: number | null,
};
export type AppCodeChallengePage = {
codeLabel: string,
switchLabel: string,
checkingLabel: string,
codeField: string,
confirmHref: string,
switchHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type AppContextData = {
installation: InstallationData,
viewer: ViewerData,
shell: ShellData,
navigation: NavigationData,
navigationRows: Record<string, NavigationRowData[]>,
navigationCounts: Record<string, NavigationCountData>,
navigationCurrent: string[],
system: SystemData,
updateBar: UpdateBarData | null,
health: HealthSummaryData | null,
searchResults?: SearchResultData[],
spotlightSearch?: SpotlightSearchData,
searchChats?: SearchChatData[],
searchWriters?: SearchWriterData[],
spotlight?: SpotlightItemData[],
menuReply?: MenuReplyData,
chartReply?: ChartReplyData,
};
export type AppearanceMenuActionData = {
readonly scheme: string,
type: string,
};
export type AppearanceSettingsPage = {
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type Argument = {
readonly span: undefined,
readonly values: ArgumentValue[],
};
export type ArgumentValue = {
readonly type: ArgumentValueType,
readonly span: undefined,
readonly values: ArgumentValue[],
readonly text: string | null,
};
export type ArgumentValueType = 'literal' | 'escape' | 'single_quoted' | 'double_quoted' | 'parameter' | 'arithmetic' | 'command_substitution' | 'process_substitution';
export type AttributeMatch = 'exact' | 'implementing';
export type AudienceType = 'actor' | 'project';
export type Authorize = 'view' | 'create' | 'update' | 'delete' | 'use' | 'leave' | 'dismiss';
export type BackupCodeChallengePage = {
codeLabel: string,
switchLabel: string,
checkingLabel: string,
codeField: string,
confirmHref: string,
switchHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BackupCodesSetupPage = {
copyLabel: string,
copiedLabel: string,
downloadLabel: string,
downloadName: string,
codes: string[],
nextHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type BadgeColour = 'lime' | 'pink' | 'yellow' | 'teal' | 'green' | 'orange' | 'violet';
export type BadgeData = {
readonly label: string,
};
export type BeforeCommandConditionData = {
readonly program: string,
readonly arguments: string[],
readonly option: string | null,
readonly value: string | null,
readonly key: string,
};
export type BeforeFileWriteConditionData = {
readonly endings: string[],
readonly key: string,
};
export type BeforeJournalToolConditionData = {
readonly tool: string,
readonly key: string,
};
export type BeforeMcpToolConditionData = {
readonly server: string,
readonly tool: string,
readonly key: string,
};
export type BehindAgent = {
readonly actorId: string,
readonly failure: string | null,
readonly isInternal: boolean,
readonly snapshot: PublicationSnapshot | null,
};
export type BesideTask = {
readonly description: string,
readonly command: string | null,
readonly isMonitor: boolean,
};
export type BindOptionData = {
readonly NonRecursive: boolean,
};
export type BreadcrumbData = {
readonly label: string,
readonly href: string,
};
export type BuildPart = {
readonly stage: string,
readonly number: number,
readonly count: number,
readonly isProgram: boolean,
};
export type BuildStep = {
readonly stream: string | null,
readonly error: string | null,
readonly aux: {
ID?: string,
} | string | null,
readonly id: string | null,
};
export type CardObject = object;
export type CardPlace = 'button' | 'window' | 'tabs';
export type ChainData = {
readonly root: string,
readonly steps: string[],
readonly depth: number,
};
export type ChartNumbersData = {
readonly source: string,
readonly status: ChartStatus,
readonly table: string | null,
readonly since: string | null,
readonly isPartial: boolean,
readonly events: string[],
readonly href: string | null,
};
export type ChartReplyData = {
readonly charts: ChartNumbersData[],
};
export type ChartStatus = 'ready' | 'empty' | 'gone' | 'off' | 'labels' | 'narrow';
export type CheckoutFileOutput = {
readonly status: CheckoutFileStatus,
readonly body: string,
};
export type CheckoutFileStatus = 'file' | 'missing' | 'too_large' | 'too_many' | 'outside' | 'written' | 'changed' | 'private';
export type ChildCardBadgeData = {
readonly count: number,
readonly needsViewer: boolean,
readonly isHidden: boolean,
};
export type ChildCardData = {
readonly key: string,
readonly label: string,
readonly icon: Icon,
readonly href: string,
readonly component: PageComponentData,
readonly isInMenu: boolean,
readonly opensWithPage: boolean,
readonly place: CardPlace,
readonly placeHref?: string,
};
export type ChildPageData = {
readonly from: string,
readonly kept: string[],
readonly dropped: string[],
};
export type ChildScreenTabData = {
readonly key: string,
readonly label: string,
readonly icon: Icon,
readonly href: string,
};
export type ChoiceDialog = {
choice: DialogChoiceData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ChosenPlace = {
readonly key: string,
readonly line: string,
readonly machineId: string,
};
export type ClaudeLogin = {
readonly claudeAiOauth: Record<string, any>,
};
export type ClearedRoom = {
readonly images: number,
readonly imageBytes: number,
readonly cacheBytes: number,
};
export type CodeBlockData = {
readonly key: string,
readonly code: string,
readonly menu: MenuData,
readonly language: string | null,
readonly firstLine: number | null,
};
export type CodeLanguage = 'php' | 'javascript' | 'typescript' | 'vue' | 'python' | 'shell' | 'ruby' | 'go' | 'rust' | 'java' | 'css' | 'html' | 'sql' | 'json' | 'yaml' | 'xml';
export type CodeSetupPage = {
codeLabel: string,
codeHint: string,
saveHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type CodeTheme = 'islands-dark' | 'islands-light' | 'darcula' | 'journal';
export type CodeThemeMenuActionData = {
readonly theme: string,
type: string,
};
export type CodexIdentity = {
readonly email: string | null,
};
export type CodexLogin = {
readonly tokens: Record<string, any>,
};
export type CodexPatchSegment = {
readonly path: string,
readonly type: FileChangeType,
readonly lines: string[],
readonly movedTo: string | null,
};
export type CollectedStarts = {
readonly counts: CommandStartCount[],
readonly until: number,
};
export type CommandData = object;
export type CommandPlace = {
readonly machineId: string | null,
readonly isOnJournal: boolean,
};
export type CommandSegment = {
readonly span: undefined,
readonly assignments: Argument[],
readonly program: Argument | null,
readonly arguments: Argument[],
readonly redirects: undefined[],
readonly join: Join,
readonly shape: string | null,
readonly behind: CommandStart | null,
readonly does: SegmentEffect,
};
export type CommandStart = {
readonly start: number,
readonly isInContainer: boolean,
};
export type CommandStartCount = {
readonly actorId: string,
readonly place: CommandPlace,
readonly interval: number,
readonly starts: number,
};
export type CompactionEnd = 'finished' | 'stopped' | 'died';
export type ComparePublicationData = {
readonly currentDigest: string,
};
export type ComparedLine = {
readonly text: string,
readonly isDifferent: boolean,
};
export type ConfirmData = {
readonly id: string,
readonly answer: string,
};
export type Container = {
readonly id: string,
readonly name: string,
};
export type ContainerConfigData = {
readonly Image: string,
readonly Cmd: string[],
readonly Env: string[],
readonly Labels: Record<string, unknown>,
readonly WorkingDir: string,
readonly HostConfig: HostConfigData,
readonly User?: string,
readonly Entrypoint?: string[],
};
export type ContainerInspection = {
readonly id: string,
readonly state: ContainerState,
readonly config: ReportedConfig,
readonly mounts: Record<string, any>[],
readonly imageDigest: string | null,
readonly hostConfig: {
Mounts?: Record<string, any>[],
Annotations?: Record<string, string>,
},
};
export type ContainerLimit = {
readonly nanoCpus: number,
readonly memoryBytes: number,
readonly cpuShares: number | null,
};
export type ContainerLoad = {
readonly name: string,
readonly container: string,
readonly holdsAgents: boolean,
readonly processorPercent: number,
readonly memoryBytes: number,
readonly isOfJournal: boolean,
readonly group: MemoryGroup,
};
export type ContainerOrigin = {
readonly name: string,
readonly folders: string[],
};
export type ContainerPurpose = 'agent' | 'driver' | 'sign-in' | 'docker' | 'task';
export type ContainerResult = {
readonly exitCode: number | null,
readonly output: string,
readonly errors: string | null,
readonly isOutOfMemory: boolean,
};
export type ContainerStart = {
readonly image: string,
readonly name: string,
readonly command: string[],
readonly environment: EnvironmentVariableBag,
readonly hosts: Record<string, string>,
readonly mounts: Mount[],
readonly labels: Record<string, string>,
readonly workingFolder: string | null,
readonly limit: ContainerLimit | null,
readonly isOffline: boolean,
readonly hasBoundedLogs: boolean,
readonly runsDocker: boolean,
readonly networkOf: string | null,
readonly groups: string[],
readonly isIsolated: boolean,
readonly annotations: Record<string, string>,
readonly logMegabytesLimit: number,
readonly scratchFolders: Record<string, number>,
readonly user: string | null,
readonly entrypoint: string[] | null,
};
export type ContainerState = {
readonly isRunning: boolean,
readonly exitCode: number,
readonly status: string,
readonly startedAt: string,
readonly isOutOfMemory: boolean,
};
export type ContainerSummary = {
readonly id: string,
readonly names: string[],
readonly image: string,
readonly state: string,
readonly status: string,
readonly created: number,
readonly labels: Record<string, string>,
readonly imageId: string | null,
readonly mounts: Record<string, any>[],
};
export type ContainerUsage = {
readonly name: string,
readonly cpu: string,
readonly memory: string,
};
export type ContainerUsageData = {
readonly cpuPercent: number | null,
readonly memoryBytes: number,
readonly memoryLimitBytes: number,
};
export type CopyLagData = {
readonly base: string,
readonly commit: string,
readonly commits: number,
readonly files: string[],
};
export type CopySnapshot = {
readonly objects: Record<string, ShapeObject>,
readonly migrations: string[],
};
export type CopyTextMenuActionData = {
readonly text: string,
type: string,
};
export type CountedStart = {
readonly segmentId: string,
readonly actorId: string,
readonly at: number,
readonly execution: string,
};
export type CreateBackgroundProcessData = {
readonly name: string,
readonly command: string,
readonly type: ProcessType,
readonly isShort: boolean,
readonly isExternal: boolean,
readonly memoryMegabytes: number | null,
readonly isEndQuoted: boolean,
readonly machine: string | null,
};
export type CreateDomainSwitchData = {
readonly domain: string,
};
export type CreateDriverRunData = {
readonly subject: string,
readonly tokenHash: string,
readonly driver: string,
readonly type: DriverRunType,
readonly workingFolder: string | null,
readonly driverImage: DriverImageData | null,
readonly folderKey: string | null,
readonly addedSubjects: string[],
readonly executionHost: string | null,
readonly isGuarded: boolean,
};
export type CreateDriverRunFileChangeData = {
readonly path: string,
readonly movedFrom: string | null,
readonly type: FileChangeType,
readonly added: number,
readonly removed: number,
readonly entries: FileChangeEntryData[],
readonly nativeKey: string | null,
readonly gitMoveType: GitMoveType | null,
readonly gitMoveCall: string | null,
};
export type CreateDriverRunHookCallData = {
readonly id?: string,
readonly event: string,
readonly payload: Record<string, any>,
readonly toolName: string | null,
readonly toolType: ToolType,
readonly detail: string | null,
readonly refusal: string | null,
readonly driverCallId: string | null,
readonly decision: HookDecision,
readonly turnId: string,
readonly nativeKey: string | null,
};
export type CreateExtensionData = {
readonly package: string,
readonly key: string,
readonly address: string,
readonly addedByActorId: string,
readonly title: string | null,
};
export type CreateExtensionVersionData = {
readonly commit: string,
readonly version: string,
readonly digest: string,
readonly files: string,
readonly facts: ExtensionFacts,
readonly refusals: {
type: string,
about: string | null,
}[],
readonly madeFor: string | null,
readonly readAccountId: string | null,
readonly readActorId: string | null,
readonly followedBranch: string | null,
};
export type CreateFirstUserData = {
readonly firstName: string,
readonly lastName: string,
readonly email: string,
readonly password: string,
};
export type CreateJournalProcessData = {
readonly journalWork: string,
readonly actorId: string,
readonly name: string,
readonly command: string,
readonly type: ProcessType,
readonly workSubject: string | null,
};
export type CreateLearnedClassificationData = {
readonly shape: string,
readonly program: string,
readonly actions: Action[],
};
export type CreateLocalAccountData = {
readonly provider: string,
};
export type CreateProcessData = {
readonly toolCallId: string,
readonly command: string,
};
export type CreatePublicationVersionData = {
readonly files: PublishedFileData[],
};
export type CreateRemovedTextData = {
readonly key: string,
};
export type CreateSetupRunData = {
readonly setup: string,
};
export type CreationConditionData = {
readonly field: string,
readonly value: string,
};
export type CreationFieldData = {
readonly name: string,
readonly label: string,
readonly type: CreationFieldType,
readonly placeholder: string | null,
readonly value: string | null,
readonly options: CreationOptionData[],
readonly chosen: string[],
readonly hint: string | null,
readonly parentName: string | null,
readonly component: PageComponentData | null,
readonly lineCount?: number,
readonly searchesServer?: boolean,
readonly enabledWhile: CreationConditionData | null,
};
export type CreationFieldType = 'text' | 'password' | 'multiline' | 'choice' | 'choices' | 'component' | 'files' | 'toggle' | 'time' | 'cards' | 'switch_line';
export type CreationFormData = {
readonly dialog: DialogReferenceData,
readonly title: string,
readonly fields: CreationFieldData[],
readonly submit: string,
readonly cancel: string,
readonly url: string,
readonly draftUrl: string | null,
readonly description: string | null,
readonly isDangerous: boolean,
};
export type CreationOptionData = {
readonly value: string,
readonly label: string,
readonly parentValue: string | null,
readonly note: string | null,
readonly isUnavailable: boolean,
readonly icon: Icon | null,
readonly dialog: DialogReferenceData | null,
readonly group?: string,
readonly dangerSubmit: string | null,
};
export type CursorPaginatedDataCollection<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = CursorPaginator<TKey, TValue>;
export type DangerActionData = {
readonly title: string,
readonly line: string | null,
readonly action: PageActionData,
};
export type DangerSectionData = {
readonly title: string,
readonly actions: DangerActionData[],
readonly forms: CreationFormData[],
};
export type DefaultAccountLabel = {
readonly base: string,
readonly taken: number,
};
export type DeleteScratchVolumeData = {
readonly agreedDigest: string,
};
export type DeletionData = {
readonly recordId: string,
readonly title: string,
readonly line: string,
readonly sections: ReaderSectionData[],
readonly deleteAction: PageActionData,
readonly choice: CreationFieldData | null,
};
export type DeliveryMethod = 'typing' | 'channel' | 'background_hook' | 'queue';
export type DeveloperSettingsPage = {
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DialogChoiceData = {
closeLabel: string,
readonly layout: SetupStepLayoutData,
};
export type DialogDraftData = {
readonly id: string,
readonly dialog: DialogReferenceData,
readonly status: DialogDraftStatus,
readonly values: Record<string, string>,
readonly refusal: string | null,
};
export type DialogDraftStatus = 'waiting' | 'filled' | 'refused';
export type DialogHeight = 'short' | 'middle' | 'tall';
export type DialogObject = object;
export type DialogReferenceData = {
readonly key: string,
readonly recordId: string | null,
readonly component: PageComponentData | null,
};
export type Disk = {
readonly key: string,
readonly name: string,
readonly totalBytes: number,
readonly freeBytes: number,
};
export type DiskSpace = {
readonly totalBytes: number,
readonly freeBytes: number,
};
export type DispatcherFault = 'receipt_missing' | 'broke';
export type DispatcherStatusResource = {
readonly id: string,
readonly installation: string,
readonly key: string,
readonly enabled: boolean,
readonly revision: number,
readonly places: number,
readonly personRevision: number,
readonly otherRevision: number,
readonly settledPersonRevision: number,
readonly settledOtherRevision: number,
readonly dueAt: string | null,
readonly lastOffer: number,
readonly outstanding: number | null,
readonly offerGeneration: number | null,
readonly expiresAt: string | null,
readonly servedRound: number | null,
readonly given: number,
readonly taken: number,
readonly failures: number,
readonly retryAt: string | null,
readonly lastFailure: string | null,
readonly lastSignalAt: string | null,
readonly lastTakenAt: string | null,
};
export type DisposableAttempt = {
readonly id: string,
readonly accountId: string,
readonly usedTokens: number,
readonly endedAt: string,
};
export type DisposableAttemptStatus = 'started' | 'answered' | 'unusable';
export type DockerImage = object;
export type DockerResize = {
readonly state: UpdateBarStatus,
readonly step: DockerResizeStep,
readonly fromMegabytes: number,
readonly toMegabytes: number,
readonly startedAt: string,
readonly reportedAt: string,
};
export type DockerResizeStep = 'agents' | 'docker' | 'journal';
export type DockerRestartData = {
readonly href: string,
readonly projects: string[],
};
export type DockerUsage = {
readonly layersBytes: number,
readonly images: ImageListing[],
readonly buildCacheBytes: number,
readonly volumeBytes: Record<string, number>,
readonly clearableBuildCacheBytes: number,
readonly unusedVolumes: string[],
};
export type DomainSettingsPage = {
domainSwitch: DomainSwitchData,
settingsBlock: Record<string, unknown> | null,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DomainSettingsPageLayout = {
domainSwitch: DomainSwitchData,
settingsBlock: Record<string, unknown> | null,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DomainSettingsPanelPageLayout = {
domainSwitch: DomainSwitchData,
settingsBlock: Record<string, unknown> | null,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DomainSwitchData = {
alwaysOnLabel: string,
readonly label: string,
readonly isCore: boolean,
readonly isOn: boolean,
readonly line: string,
readonly stoppingLines: string[],
readonly confirmTitle: string,
readonly confirmLabel: string,
readonly cancelLabel: string,
readonly action: PageActionData,
};
export type DomainSwitchResource = {
readonly id: string,
readonly domain: string,
readonly isOn: boolean,
readonly createdAt: string,
readonly updatedAt: string,
};
export type DoneSetupPage = {
where: SetupWhereData | null,
nextHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type DriverImageData = {
readonly providerDigest: string,
readonly machine: string,
readonly platform: string,
readonly imageDigest: string,
readonly commands: string[],
readonly selectionDigest: string | null,
readonly proofDigest: string | null,
readonly resumeBlock: ImageResumeBlock,
readonly sealDigest: string | null,
readonly sealPaths: SealPaths | null,
};
export type DriverImageResource = {
readonly id: string,
readonly installation: string,
readonly machine: string,
readonly platform: string,
readonly contentKey: string,
readonly privateTag: string,
readonly generation: number,
readonly ownerHash: string | null,
readonly expiresAt: string | null,
readonly status: DriverImageStatus,
readonly imageDigest: string | null,
readonly lastUsedAt: string | null,
readonly removedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly name: string | null,
readonly uses: DriverImageUseResource[],
};
export type DriverImageStatus = 'reserved' | 'published' | 'retired' | 'removed';
export type DriverImageUseResource = {
readonly id: string,
readonly driverImageId: string,
readonly reservationKey: string,
readonly expiresAt: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: DriverImageResource | null,
};
export type DriverMarkData = {
readonly label: string,
readonly markUrl: string,
readonly hasBrandColours: boolean,
};
export type DriverOutputType = 'text' | 'turn_completed' | 'turn_failed' | 'sign_in_refused';
export type DriverReleaseStatus = 'found' | 'current' | 'replaced' | 'refused';
export type DriverRunFileChangeResource = {
readonly id: string,
readonly driverRunId: string,
readonly path: string,
readonly movedFrom: string | null,
readonly type: FileChangeType,
readonly added: number,
readonly removed: number,
readonly entries: FileChangeEntryData[],
readonly createdAt: string,
readonly updatedAt: string,
readonly nativeKey: string | null,
readonly callPathKey: string | null,
readonly gitMoveType: GitMoveType | null,
readonly gitMoveCall: string | null,
readonly root: DriverRunResource | null,
};
export type DriverRunHookCallResource = {
readonly id: string,
readonly driverRunId: string,
readonly driverCallId: string | null,
readonly turnId: string | null,
readonly number: number,
readonly event: string,
readonly payload: Record<string, any>,
readonly createdAt: string,
readonly updatedAt: string,
readonly toolName: string | null,
readonly toolType: ToolType,
readonly detail: string | null,
readonly refusal: string | null,
readonly decision: HookDecision | null,
readonly nativeKey: string | null,
readonly dispatchedNativeKey: string | null,
readonly root: DriverRunResource | null,
};
export type DriverRunResource = {
readonly id: string,
readonly actorId: string,
readonly currentTurnId: string | null,
readonly workScopeId: string | null,
readonly hostRunId: string | null,
readonly subject: string,
readonly tokenHash: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly isEnded: boolean,
readonly driver: string,
readonly type: DriverRunType,
readonly workingFolder: string | null,
readonly isStopRequested: boolean,
readonly driverImage: DriverImageData | null,
readonly contextPercent: number | null,
readonly folderKey: string | null,
readonly reusedTokenHash: string | null,
readonly isInTurn: boolean,
readonly addedSubjects: string[],
readonly contextWindow: number | null,
readonly executionHost: string | null,
readonly hasFailed: boolean,
readonly reportedModel: string | null,
readonly isGuarded: boolean,
readonly skipsPermissions: boolean | null,
readonly stoppedWork: StoppedWork,
readonly compaction: RunCompaction,
readonly isCutShort: boolean,
readonly awaitingNativeRequests: DriverRunHookCallResource[] | null,
readonly fileChanges: DriverRunFileChangeResource[] | null,
readonly fileChangesInOrder: DriverRunFileChangeResource[] | null,
readonly hookCalls: DriverRunHookCallResource[] | null,
readonly hostRun: DriverRunResource | null,
readonly newestHookCalls: DriverRunHookCallResource[] | null,
readonly newestTurnBounds: DriverRunHookCallResource[] | null,
readonly observedRuns: DriverRunResource[] | null,
readonly refusedStops: DriverRunHookCallResource[] | null,
readonly isActivityRead: boolean,
readonly newestCallAt: string | null,
readonly newestCallNumber: number | null,
readonly hasDoneWork: boolean | null,
};
export type DriverRunSubjectResource = {
readonly id: string,
readonly driverRunId: string,
readonly subject: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: DriverRunResource | null,
};
export type DriverRunToolCall = {
readonly request: DriverRunHookCallResource,
readonly input: string,
readonly output: string | null,
readonly printed: string | null,
readonly workingFolder: string | null,
readonly webPages: WebPage[],
readonly finishedAt: string | null,
readonly purpose: string | null,
readonly isAboutFile: boolean,
readonly hasFailed: boolean,
};
export type DriverRunType = 'turn' | 'terminal' | 'observed';
export type DriverTextType = 'thinking' | 'reply';
export type EditedText = {
readonly text: string,
readonly authorId: string | null,
};
export type EditorAddressData = {
readonly key: string,
readonly saveHref: string | null,
};
export type EditorCommandSet = {
readonly update: string,
readonly publish: string,
readonly restore: string,
};
export type EditorDetailData = {
readonly name: string,
readonly label: string,
readonly value: string,
readonly type: EditorDetailType,
readonly choices: Record<string, string>,
readonly placeholder: string | null,
readonly saveHref: string | null,
readonly pill: ReaderPillData | null,
};
export type EditorDetailType = 'heading' | 'fact' | 'text' | 'choice' | 'switch' | 'pill';
export type EditorFieldsData = {
titlePlaceholder: string,
bodyPlaceholder: string,
readonly titleLimit: number | null,
readonly filesHref: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly placeholders: Record<string, string>,
readonly isTitleFixed: boolean,
};
export type EditorPageLayout = {
text: EditorTextData,
textFields: EditorFieldsData,
textAddress: EditorAddressData,
shipped: ShippedStateData | null,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type EditorTextData = {
readonly title: string,
readonly shownTitle: string,
readonly titleName: string,
readonly body: string,
readonly textVersion: number,
readonly authorName: string,
readonly authorLine: string,
readonly authorTime: string | null,
readonly primaryAction: PageActionData | null,
readonly recordNames: Record<string, RecordNameData>,
readonly previousBody: string | null,
};
export type EditorVersionData = {
readonly key: string,
readonly name: string,
readonly time: string,
readonly href: string,
readonly isShown: boolean,
readonly detail: string | null,
readonly change: string | null,
};
export type EffortLevel = 'low' | 'medium' | 'high' | 'xhigh' | 'max' | 'ultra';
export type ElapsedTime = {
readonly since: string | null,
};
export type ElsewhereCardData = {
readonly label: string,
readonly line: string,
};
export type EmailSetupPage = {
emailLabel: string,
email: string | null,
saveHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type EndedLeftCommandData = {
readonly name: string,
readonly container: string,
readonly agent: string,
readonly endedAt: number,
};
export type EngineMode = 'running' | 'stopped';
export type EngineOwnerResource = {
readonly id: string,
readonly installation: string,
readonly instance: string,
readonly generation: number,
readonly round: number,
readonly mode: EngineMode,
readonly progressedAt: string,
};
export type EngineServiceItemData = {
readonly container: string,
readonly name: string,
readonly isRunning: boolean,
readonly statusLabel: string,
readonly startedAt: string,
readonly restarts: number,
readonly logHref: string,
readonly role: string | null,
readonly health: string | null,
readonly cpu: string | null,
readonly memory: string | null,
};
export type EnvironmentVariableBag = object;
export type EventRouteData = {
readonly key: string,
readonly place: string,
readonly actorId: string,
readonly happenedAt: string,
readonly text: string,
readonly chain: ChainData | null,
readonly subject: string | null,
};
export type ExampleFrameData = {
readonly closeHref: string,
readonly useDialog: DialogReferenceData | null,
};
export type ExecConfigData = {
readonly Cmd: string[],
readonly AttachStdout: boolean,
readonly AttachStderr: boolean,
readonly Env: string[],
readonly User: string | null,
readonly WorkingDir: string | null,
};
export type ExecStart = {
readonly command: string[],
readonly environment: EnvironmentVariableBag,
readonly user: string | null,
readonly workingFolder: string | null,
};
export type ExecStartConfigData = {
readonly Detach: boolean,
readonly Tty: boolean,
};
export type ExecState = {
readonly isRunning: boolean,
readonly exitCode: number | null,
};
export type ExpectedMemory = {
readonly bytes: number,
readonly runCount: number,
};
export type ExtensionAccountData = {
readonly name: string,
readonly line: string,
};
export type ExtensionActionsData = {
readonly buttons: PageActionData[],
readonly forms: CreationFormData[],
};
export type ExtensionChange = 'install' | 'uninstall-keep' | 'uninstall-delete';
export type ExtensionDataChoice = 'keep' | 'delete';
export type ExtensionDetailData = {
readonly frame: ExtensionFrameData,
readonly switch: DomainSwitchData | null,
readonly actions: ExtensionActionsData,
readonly notice: string | null,
readonly switchWord: string | null,
readonly openHref: string | null,
readonly openLabel: string,
readonly installedLine: string | null,
readonly dataTitle: string,
readonly dataLine: string,
readonly uninstallName: string,
readonly uninstallLine: string,
readonly isInstalled: boolean,
readonly setup: ExtensionSetupRowData | null,
readonly run: ExtensionRunData | null,
readonly listHref: string,
readonly goneNotice: string | null,
readonly copyLabel: string,
readonly newLine: string | null,
readonly update: ExtensionUpdateData | null,
readonly lookNow: PageActionData | null,
};
export type ExtensionDomainData = {
readonly title: string,
readonly description: string | null,
};
export type ExtensionFactData = {
readonly label: string,
readonly value: string,
readonly count: number | null,
readonly href: string | null,
readonly linkLabel: string | null,
readonly texts: ExtensionTextData[],
};
export type ExtensionFacts = {
readonly package: string | null,
readonly title: string | null,
readonly description: string | null,
readonly license: string | null,
readonly authors: string[],
readonly madeFor: string | null,
readonly requiredDomains: string[],
readonly optionalDomains: string[],
readonly disables: string[],
readonly pages: string[],
readonly tools: string[],
readonly recordTypes: string[],
readonly states: string[],
readonly commands: string[],
readonly navigation: ExtensionMenuRowData[],
readonly changesMenu: boolean,
readonly settings: string[],
readonly migrations: string[],
readonly tables: string[],
readonly agentTexts: string[],
readonly everyPage: string[],
readonly unread: string[],
readonly pageTitles: Record<string, string>,
readonly domains: string[],
readonly domainTexts: ExtensionDomainData[],
readonly screenshots: ExtensionScreenshotData[],
};
export type ExtensionFailure = 'refused' | 'files' | 'build' | 'check' | 'try' | 'backup' | 'copy' | 'tables' | 'page' | 'load' | 'start' | 'stopped' | 'interrupted' | 'space' | 'memory' | 'unsupported' | 'delete' | 'unnoted' | 'release';
export type ExtensionFetchData = {
readonly state: ExtensionFetchState,
readonly title: string,
readonly text: string | null,
readonly accounts: ExtensionAccountData[],
readonly connectHref: string | null,
readonly connectLabel: string,
readonly connectLine: string,
readonly icon: Icon,
readonly href: string | null,
readonly asked: string | null,
readonly link: string | null,
readonly choices: SetupOptionData[],
readonly looksAgain: boolean,
};
export type ExtensionFetchNote = {
readonly state: ExtensionFetchState,
readonly repository: string,
readonly host: string,
readonly accounts: string[],
readonly choices: {
id: string,
name: string,
login: string,
}[],
readonly versionId: string | null,
readonly asked: string | null,
readonly link: string | null,
};
export type ExtensionFetchState = 'looking' | 'missing' | 'found' | 'choose';
export type ExtensionFieldData = {
readonly fetchUrl: string,
readonly stopUrl: string,
readonly stopLabel: string,
readonly placeholder: string,
readonly fieldLabel: string,
readonly reviewLabel: string,
readonly againLabel: string,
readonly likeLabel: string,
readonly example: string,
};
export type ExtensionFrameData = {
readonly backLabel: string,
readonly backHref: string,
readonly name: string,
readonly icon: Icon | `${string}:${string}`,
readonly line: string | null,
readonly repository: string,
readonly repositoryHref: string,
readonly isAtGithub: boolean,
readonly detailsTitle: string,
readonly details: ExtensionFactData[],
readonly version: string | null,
readonly fitText: string | null,
readonly isFitting: boolean,
};
export type ExtensionInstallData = {
readonly install: PageActionData | null,
readonly forms: CreationFormData[],
readonly run: ExtensionRunData | null,
readonly installedHref: string | null,
readonly opensSetup: boolean,
readonly notYet: string | null,
readonly stoppedNotice: string | null,
};
export type ExtensionListData = {
readonly installedTitle: string,
readonly installed: ExtensionRowData[],
readonly emptyText: string,
readonly keptTitle: string,
readonly kept: ExtensionRowData[],
};
export type ExtensionLookData = {
readonly frame: ExtensionFrameData,
readonly pictures: ExtensionPictureData[],
readonly previousLabel: string,
readonly nextLabel: string,
readonly doesTitle: string,
readonly does: string[],
readonly changesTitle: string,
readonly changes: string[],
readonly missingTitle: string,
readonly refusals: string[],
readonly checkAgainLabel: string,
readonly nothingInstalled: string,
readonly fetchUrl: string,
readonly link: string,
readonly warning: string,
readonly openLabel: string,
readonly copyLabel: string,
};
export type ExtensionMenuRowData = {
readonly route: string,
readonly label: string,
readonly section: NavigationSection,
readonly position: number,
};
export type ExtensionName = {
readonly package: string,
readonly key: string,
};
export type ExtensionPictureData = {
readonly src: string,
readonly width: number,
readonly height: number,
readonly place: string,
readonly label: string,
readonly caption: string | null,
};
export type ExtensionReading = {
readonly facts: ExtensionFacts,
readonly usedClasses: string[],
readonly requirements: string[],
readonly refusals: ExtensionRefusal[],
};
export type ExtensionRefusal = {
readonly type: ExtensionRefusalType,
readonly about: string | null,
};
export type ExtensionRefusalType = 'bad_path' | 'same_name_but_capitals' | 'bad_package_name' | 'package_taken' | 'other_address' | 'no_domain' | 'domain_name_taken' | 'namespace_taken' | 'unlisted_domain' | 'circular_domains' | 'prefix_taken' | 'migration_taken' | 'requirement_refused' | 'php_extension_missing' | 'domain_missing' | 'classes_missing' | 'replaces_screens' | 'changes_colors' | 'foreign_file' | 'older_than_data' | 'unsent_group';
export type ExtensionRelations = {
readonly tables: string[],
readonly sequences: string[],
};
export type ExtensionRemovalData = {
readonly deletesData: boolean,
readonly backsUp: boolean,
};
export type ExtensionResource = {
readonly id: string,
readonly addedByActorId: string,
readonly removalApprovedByActorId: string | null,
readonly installedVersionId: string | null,
readonly package: string,
readonly key: string,
readonly title: string | null,
readonly address: string,
readonly facts: ExtensionFacts | null,
readonly dataKeptAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly removalApprovedAt: string | null,
readonly removalUsedAt: string | null,
readonly removalDeletesData: boolean,
readonly removalBacksUp: boolean,
readonly newestCommit: string | null,
readonly newestVersion: string | null,
readonly newestLookedAt: string | null,
readonly newestTriedAt: string | null,
readonly newestUnreachable: boolean,
readonly versions: ExtensionVersionResource[],
};
export type ExtensionRoot = {
readonly namespace: string,
readonly name: string,
};
export type ExtensionRowData = {
readonly name: string,
readonly line: string,
readonly href: string | null,
readonly isOff: boolean,
readonly icon: Icon | `${string}:${string}`,
readonly switch: DomainSwitchData | null,
readonly actions: ExtensionActionsData,
readonly menu: MenuReferenceData | null,
readonly update: ExtensionUpdateData | null,
};
export type ExtensionRun = {
readonly change: ExtensionChange,
readonly id: string,
readonly subject: string | null,
readonly result: UpdateResult | null,
readonly step: ExtensionStep | null,
readonly failure: ExtensionFailure | null,
readonly detail: string | null,
readonly isBack: boolean,
readonly hasRun: boolean,
readonly started: string | null,
readonly finished: string | null,
readonly times: Record<string, number>,
};
export type ExtensionRunData = {
readonly title: string,
readonly line: string,
readonly isFailed: boolean,
readonly time: string | null,
readonly steps: ExtensionStepData[],
readonly footText: string | null,
readonly stop: PageActionData | null,
readonly retry: PageActionData | null,
readonly report: string | null,
};
export type ExtensionScreenshotData = {
readonly name: string,
readonly type: string,
readonly width: number,
readonly height: number,
readonly caption: string | null,
};
export type ExtensionScreenshots = {
readonly shown: ExtensionScreenshotData[],
readonly wrong: Record<string, string>,
};
export type ExtensionSettingsPage = {
detail: ExtensionDetailData,
extensionFetch: ExtensionFetchData | null,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ExtensionSetupFrameData = {
readonly pathLabel: string,
readonly pathHref: string,
readonly here: string,
readonly stepWord: string | null,
readonly laterLabel: string,
};
export type ExtensionSetupRowData = {
readonly heading: string,
readonly name: string,
readonly line: string,
readonly buttonLabel: string,
readonly href: string,
};
export type ExtensionSetupStepPageLayout = {
frame: ExtensionSetupFrameData,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ExtensionSize = {
readonly bytes: number,
readonly tables: number,
};
export type ExtensionStanding = {
readonly status: ExtensionStatus,
readonly versionId: string | null,
};
export type ExtensionStatus = 'installing' | 'uninstalling' | 'couldnt_install' | 'on' | 'off' | 'switched_off_from_outside' | 'left_out' | 'kept_data' | 'not_installed';
export type ExtensionStep = 'fetch' | 'build' | 'backup' | 'try' | 'tables' | 'switch';
export type ExtensionStepData = {
readonly name: string,
readonly state: ExtensionStepState,
readonly note: string | null,
readonly took: string | null,
};
export type ExtensionStepState = 'done' | 'now' | 'waiting' | 'failed';
export type ExtensionTextData = {
readonly name: string,
readonly text: string | null,
};
export type ExtensionUpdateData = {
readonly label: string,
readonly url: string,
};
export type ExtensionVersionResource = {
readonly id: string,
readonly extensionId: string,
readonly approvedByActorId: string | null,
readonly readAccountId: string | null,
readonly readActorId: string | null,
readonly commit: string,
readonly version: string,
readonly madeFor: string | null,
readonly digest: string,
readonly facts: ExtensionFacts,
readonly refusals: {
type: string,
about: string | null,
}[],
readonly approvedAt: string | null,
readonly usedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly followedBranch: string | null,
readonly extension: ExtensionResource | null,
};
export type ExtensionVersionSettingsPage = {
look: ExtensionLookData,
extensionInstall: ExtensionInstallData,
extensionFetch: ExtensionFetchData | null,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ExtensionsNow = {
readonly installed: Record<string, InstalledExtension>,
readonly status: UpdateStatus,
readonly requestedVersionId: string | null,
readonly requestedRemovalId: string | null,
};
export type ExtensionsPageLayout = {
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ExtensionsSettingsPage = {
extensions: ExtensionListData,
extensionFetch: ExtensionFetchData | null,
extensionField: ExtensionFieldData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ExtraSecuritySetupPage = {
notNowLabel: string,
notNowHref: string,
turnOnHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type FailAccountLoginData = {
readonly failure: string | null,
readonly failureType: AccountLoginFailure | null,
};
export type FetchExtensionData = {
readonly link: string,
readonly version: string | null,
readonly asked: string | null,
readonly account: string | null,
};
export type FetchRun = {
readonly containerName: string,
readonly goesOn: unknown,
};
export type FetchedRepository = {
readonly commit: string,
readonly files: Record<string, string>,
};
export type FieldChangeData = {
readonly name: string,
readonly href: string,
};
export type FileChangeData = {
readonly path: string,
readonly type: FileChangeType,
readonly added: number,
readonly removed: number,
readonly entries: FileChangeEntryData[],
readonly movedFrom?: string,
};
export type FileChangeEntryData = {
readonly type: string,
readonly text: string,
};
export type FileChangeType = 'create' | 'update' | 'delete' | 'move';
export type FinishProcessData = {
readonly exitCode?: number,
readonly output: string | null,
readonly memory: UsedMemoryData | null,
};
export type FirstAccountDraftData = {
readonly firstName: string | null,
readonly lastName: string | null,
readonly email: string | null,
};
export type FoldGroupsMenuActionData = {
readonly isOpen: boolean,
type: string,
};
export type FolderEntry = {
readonly name: string,
readonly bytes: number,
};
export type FolderReachData = {
readonly folder: string,
readonly startFolder: string,
readonly copiesFolder: string,
readonly home: string,
readonly openFolders: string[],
readonly namedFolders: string[],
readonly readsOutside: boolean,
readonly outputFolders: string[],
readonly driverFolders: string[],
};
export type FolderSnapshot = {
readonly entries: FolderEntry[],
readonly digest: string,
};
export type FoundByWords = {
readonly named: undefined[],
readonly texts: FoundText[],
};
export type FoundSignIn = {
readonly service: string,
readonly number: number,
readonly username: string | null,
readonly server: string | null,
};
export type FoundText = {
readonly record: undefined,
readonly match: SearchMatch,
readonly score: number,
};
export type FramePosition = {
readonly depth: number,
};
export type FullScreenMenuActionData = {
type: string,
};
export type GitMove = {
readonly type: GitMoveType,
readonly call: string,
};
export type GitMoveType = 'merge' | 'checkout' | 'rebase' | 'pull' | 'cherry_pick' | 'stash';
export type HandedOverExtension = {
readonly package: string,
readonly key: string,
readonly domains: string[],
readonly commit: string,
readonly digest: string,
readonly files: Record<string, string>,
};
export type HandedOverRemoval = {
readonly package: string,
readonly key: string,
readonly deletesData: boolean,
readonly backsUp: boolean,
};
export type HealthAlertItemData = {
readonly measure: HealthMeasure,
readonly title: string,
readonly value: string,
readonly valueOfTotal: string,
readonly cause: string | null,
readonly since: string | null,
readonly href: string,
readonly ignoreHref: string | null,
};
export type HealthAlertResource = {
readonly id: string,
readonly measure: HealthMeasure,
readonly startedAt: string,
readonly shownAt: string | null,
readonly endedAt: string | null,
readonly ignoredUntil: string | null,
};
export type HealthCauseData = {
readonly name: string,
readonly value: string,
readonly facts: HealthFactData[],
readonly href: string | null,
};
export type HealthData = {
readonly measuredAt: string | null,
readonly isWell: boolean,
readonly groups: HealthMeasureGroupData[],
readonly solved: SolvedAlertData[],
};
export type HealthFactData = {
readonly label: string,
readonly value: string,
};
export type HealthMeasure = 'rounds' | 'stopped-services' | 'agent-images' | 'toolkit-images' | 'machine-program' | 'public-address' | 'disk-space' | 'memory' | 'service-memory' | 'blocked' | 'queue' | 'failed-jobs' | 'set-aside-hooks' | 'left-commands' | 'processor' | 'docker-priority' | 'agent-priority' | 'second-journal' | 'copies' | 'temporary-files' | 'chat-folders' | 'database' | 'pages' | 'agent-steps' | 'terminal-hooks' | 'terminal-requests' | 'command-wait';
export type HealthMeasureData = {
readonly measure: HealthMeasure,
readonly name: string,
readonly state: HealthStatus,
readonly isLed: boolean,
readonly value: string,
readonly limit: string,
readonly isNoneAllowed: boolean,
readonly share: string | null,
readonly since: string | null,
readonly ignoredUntil: string | null,
readonly points: (number| null)[],
readonly limitPoint: number,
readonly nearPoint: number,
readonly href: string,
readonly isOpen: boolean,
};
export type HealthMeasureGroupData = {
readonly state: HealthStatus,
readonly label: string,
readonly count: number,
readonly measures: HealthMeasureData[],
};
export type HealthMeasurePage = {
healthMeasure: HealthMeasurePanelData,
healthMeasures: HealthData,
agentActivity: AgentActivityData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HealthMeasurePanelData = {
readonly measure: HealthMeasureData,
readonly valueOfTotal: string,
readonly top: number,
readonly pointValues: string[],
readonly sharePoints: (number| null)[],
readonly causes: HealthCauseData[],
readonly lead: HealthRelatedData | null,
readonly slowed: HealthRelatedData[],
readonly ignoreHref: string | null,
readonly resumeHref: string | null,
readonly restart: DockerRestartData | null,
};
export type HealthPageLayout = {
healthMeasures: HealthData,
agentActivity: AgentActivityData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HealthPointResource = {
readonly id: string,
readonly measure: HealthMeasure,
readonly startsAt: string,
readonly value: number,
readonly peak: number,
readonly limit: number,
readonly total: string | null,
readonly journalShare: string | null,
readonly causes: Record<string, any>[],
readonly nearSince: string | null,
readonly measuredAt: string,
};
export type HealthReading = {
readonly measure: HealthMeasure,
readonly value: number,
readonly limit: number,
readonly causes: HealthCauseData[],
readonly total: number | null,
readonly journalShare: number | null,
};
export type HealthRelatedData = {
readonly name: string,
readonly value: string,
readonly since: string | null,
readonly href: string,
};
export type HealthSettingsPage = {
healthMeasures: HealthData,
agentActivity: AgentActivityData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HealthStatus = 'over' | 'near' | 'ignored' | 'fine';
export type HealthSummaryData = {
readonly alerts: HealthAlertItemData[],
readonly near: HealthAlertItemData[],
readonly solved: SolvedAlertData | null,
readonly href: string,
readonly hasBar: boolean,
};
export type HelpArea = 'subjects' | 'guide' | 'tools';
export type HelpFrontData = {
readonly title: string,
readonly line: string,
readonly subjects: ReadingLinkData[],
};
export type HelpGuidePage = {
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HelpHomePage = {
subjects: ReadingLinkData[],
areas: ReadingLinkData[],
fronts: HelpFrontData[],
journalLink: ReadingLinkData | null,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HelpJournalPage = {
subjects: ReadingLinkData[],
areas: ReadingLinkData[],
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HelpPageLayout = {
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HelpSubjectPage = {
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HelpToolData = {
readonly name: string,
readonly description: string,
readonly fields: ToolFieldData[],
readonly answer: ToolAnswerData | null,
readonly related: ReadingLinkData[],
};
export type HelpToolGroupData = {
readonly key: string,
readonly title: string,
readonly href: string,
readonly tools: HelpToolLineData[],
};
export type HelpToolLineData = {
readonly name: string,
readonly description: string,
readonly href: string,
};
export type HelpToolPage = {
tool: HelpToolData | null,
missingTool: MissingToolData | null,
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HelpToolsPage = {
toolGroups: HelpToolGroupData[],
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type HereDocument = {
readonly delimiter: string,
readonly isQuoted: boolean,
readonly stripsTabs: boolean,
readonly body: undefined,
readonly bodyArgument: Argument | null,
};
export type HoldStatus = 'open' | 'held' | 'without_redis';
export type HoldingProcessData = {
readonly processId: string,
readonly name: string,
readonly reference: string,
};
export type HookDecision = 'allow' | 'deny' | 'neutral' | 'stop';
export type HookEventData = {
readonly call: Record<string, any>,
readonly response: HookResponseData,
readonly textKeys: string[],
readonly segments: WrappedSegmentData[],
readonly cameAt: number | null,
readonly waitedMs: number | null,
readonly line: ShellLine | null,
readonly refusalKeys: string[],
};
export type HookGap = {
readonly milliseconds: number,
readonly isBeside: boolean,
readonly isShorterThanWork: boolean,
};
export type HookResponseData = {
readonly decision: HookDecision,
readonly reason: string | null,
readonly shellCommand: string | null,
readonly context: string | null,
};
export type HookTiming = {
readonly actorId: string,
readonly driver: string,
readonly hookType: string,
readonly toolType: string,
readonly isRefused: boolean,
readonly isSpoken: boolean,
readonly cameAt: number,
readonly repliedAt: number,
readonly walkedMs: number,
readonly recordedMs: number,
readonly afterMs: number,
readonly lineMs: number | null,
readonly doorMs: number | null,
};
export type HookToolUse = {
readonly toolUseId: string | null,
readonly input: string,
readonly output: string,
readonly printed: string | null,
readonly webPages: WebPage[],
readonly handedWork: string | null,
readonly purpose: string | null,
readonly isAboutFile: boolean,
readonly hasFailed: boolean,
};
export type HookType = 'SessionStart' | 'SessionResume' | 'UserPromptSubmit' | 'PreToolUse' | 'PostToolUse' | 'Stop' | 'SessionEnd' | 'Wake' | 'Interrupt' | 'SubagentStart' | 'SubagentStop' | 'PreCompact' | 'PostCompact';
export type HostConfigData = {
readonly Init: boolean,
readonly ExtraHosts: string[],
readonly Mounts: MountConfigData[],
readonly NanoCpus?: number,
readonly Memory?: number,
readonly LogConfig: {
Type: string,
Config: Record<string, string>,
},
readonly MemorySwap?: number,
readonly CpuShares?: number,
readonly NetworkMode?: string,
readonly Devices?: {
PathOnHost: string,
PathInContainer: string,
CgroupPermissions: string,
}[],
readonly SecurityOpt?: string[],
readonly GroupAdd?: string[],
readonly MaskedPaths?: string[],
readonly ReadonlyPaths?: string[],
readonly ReadonlyRootfs?: boolean,
readonly Tmpfs?: Record<string, string>,
readonly PidsLimit?: number,
readonly CapDrop?: string[],
readonly Annotations?: Record<string, string>,
};
export type Icon = 'home' | 'search' | 'speech' | 'float' | 'reply' | 'copy' | 'smile' | 'flag' | 'todos' | 'filter' | 'lines' | 'document' | 'report' | 'command' | 'page' | 'sidebar-collapse' | 'sidebar-expand' | 'sign-out' | 'keyboard' | 'activity' | 'stop' | 'help' | 'accounts' | 'connections' | 'sequence' | 'clock' | 'settings' | 'agents' | 'user' | 'unassigned' | 'id-card' | 'book' | 'books' | 'folder' | 'github' | 'gitlab' | 'sentry' | 'tunler' | 'ngrok' | 'laptop' | 'file' | 'term' | 'toolbox' | 'layers' | 'code' | 'refresh' | 'dashboard' | 'start' | 'arrow' | 'back' | 'plus' | 'tick' | 'bulb' | 'chip' | 'bolt' | 'minimize' | 'records' | 'bell' | 'journal' | 'sun' | 'moon' | 'appearance' | 'monitor' | 'wide' | 'branch' | 'lock' | 'pop-out' | 'pin' | 'star' | 'users' | 'close' | 'chevron' | 'chevron-down' | 'tab' | 'plug' | 'power' | 'link' | 'userplus' | 'note' | 'tag' | 'pencil' | 'trash' | 'flask' | 'hammer' | 'server' | 'eye';
export type IconStatus = 'open' | 'working' | 'testing' | 'checking' | 'waiting' | 'resting' | 'done' | 'cancelled' | 'failed' | 'faint' | 'loading';
export type ImageBuildStep = {
readonly stage: string,
readonly number: number,
readonly count: number,
readonly command: string,
readonly packages: string[],
readonly compiled: string[],
};
export type ImageChange = {
readonly operation: ImageOperation,
readonly installation: string,
readonly machine: string,
readonly platform: string,
readonly key: string,
readonly generation: number,
readonly expiresAt: string,
readonly imageDigest: string | null,
readonly useKey: string | null,
readonly ownerHash: string | null,
readonly tag: string | null,
readonly name: string | null,
};
export type ImageDefinition = {
readonly key: string,
readonly name: string,
readonly folder: string,
readonly sources: SourceImage[],
readonly recipe: undefined,
};
export type ImageInspection = {
readonly id: string,
readonly os: string,
readonly architecture: string,
readonly config: Record<string, any>,
readonly rootFs: {
Type?: string,
Layers?: string[],
},
readonly repoTags: string[],
};
export type ImageListing = {
readonly id: string,
readonly created: number,
readonly size: number,
readonly sharedSize: number,
readonly repoTags: string[] | null,
readonly repoDigests: string[] | null,
};
export type ImageMachine = {
readonly id: string,
readonly os: string,
readonly architecture: string,
};
export type ImageOperation = 'reserve' | 'publish' | 'hold' | 'release' | 'retire' | 'stamp_removal';
export type ImageResumeBlock = 'none' | 'version_changed' | 'version_unknown' | 'resume_failed';
export type ImageSeal = {
readonly paths: SealPaths,
readonly digest: string,
};
export type ImageSummary = {
readonly id: string,
readonly repoTags: string[],
};
export type InstallationData = {
readonly name: string,
readonly version: string,
readonly versionLabel: string,
readonly host: string,
readonly isHosted: boolean,
readonly isDevelopment: boolean,
readonly codeTheme: CodeTheme,
};
export type InstalledExtension = {
readonly package: string,
readonly domains: string[],
readonly version: string,
readonly commit: string,
readonly leftOut: string | null,
};
export type InstallerCode = {
readonly code: string,
readonly opensJournal: boolean,
};
export type Instruction = {
readonly key: string,
readonly section: InstructionSection,
readonly text: string,
readonly authorId: string | null,
readonly position: number,
};
export type InstructionFileFormat = {
readonly files: string[],
readonly readsEveryFile: boolean,
readonly importPrefix: string | null,
readonly importDepth: number,
readonly maxBytes: number | null,
readonly privateFiles: string[],
};
export type InstructionPreviewData = {
readonly agents: CreationOptionData[],
readonly agentId: string | null,
readonly access: string,
readonly pieces: InstructionPreviewPieceData[],
readonly size: string,
readonly tooLongNote: string | null,
readonly notes: string[],
};
export type InstructionPreviewPieceData = {
readonly key: string,
readonly label: string,
readonly source: string,
readonly size: string,
readonly text: string,
readonly isFile: boolean,
};
export type InstructionSection = 1 | 2 | 3 | 4 | 5;
export type Interpreter = 'php' | 'python' | 'node' | 'bun' | 'ruby' | 'perl' | 'lua' | 'Rscript' | 'osascript' | 'sh' | 'dash' | 'bash' | 'zsh';
export type IsolationLevel = 'begin isolation level serializable' | 'begin isolation level repeatable read';
export type Join = 'and' | 'or' | 'pipe' | 'pipe_with_errors' | 'sequence' | 'background' | 'end';
export type JoinPage = {
passwordLabel: string,
passwordHint: string,
creatingLabel: string,
createHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type JournalData = object;
export type JournalDto = object;
export type JournalResource = object;
export type KeptCall = {
readonly tool: string,
readonly arguments: Record<string, any>,
};
export type KeptDriverData = {
readonly folder: string,
readonly digest: string,
readonly tokenHash: string,
};
export type KeptRequestData = {
readonly method: string,
readonly address: string,
readonly input: Record<string | number, any>,
readonly userId: string,
readonly sessionDigest: string,
readonly passwordDigest: string,
};
export type KeyboardHelpMenuActionData = {
type: string,
};
export type LabelledTextData = {
readonly heading: string,
readonly text: string,
};
export type LearnShellClassificationData = {
readonly segment: string,
readonly actions: Action[],
};
export type LearnedClassificationResource = {
readonly id: string,
readonly actorId: string,
readonly shape: string,
readonly program: string,
readonly actions: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type LeftCommand = {
readonly container: string,
readonly minutes: number,
readonly name: string,
};
export type LeftOutPackage = {
readonly package: string,
readonly version: string,
readonly missing: string,
};
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type LineComparison = {
readonly first: ComparedLine[],
readonly second: ComparedLine[],
};
export type LineOutcome = 'complete' | 'unsupported' | 'invalid' | 'limit_exceeded';
export type LinePlace = {
readonly processId: string,
readonly number: number,
readonly isShort: boolean,
readonly status: ProcessStatus,
readonly executionHost: string | null,
readonly isPlaced: boolean,
};
export type LineRefusalsData = {
readonly waits: string | null,
readonly belongsInProcess: string | null,
readonly endsPrograms: string | null,
readonly readsEnvironment: string | null,
};
export type LineShortage = {
readonly cause: LineShortageCause,
readonly neededBytes: number,
readonly freeBytes: number,
readonly startingBytes: number,
};
export type LineShortageCause = 'container-memory' | 'terminal-memory' | 'processor';
export type LineWait = {
readonly processId: string,
readonly since: number,
readonly shortage: LineShortage,
};
export type LinkAddress = {
readonly origin: string,
readonly door: LinkDoor,
readonly seenAt: string | null,
};
export type LinkDoor = 'direct' | 'tunnel';
export type LinkResource = {
readonly id: string,
readonly actorId: string,
readonly sourceId: string,
readonly targetId: string,
readonly sourceType: string,
readonly targetType: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type ListBadgeData = {
readonly label: string,
readonly colour: BadgeColour,
};
export type ListDetailData = {
readonly component: PageComponentData,
readonly isListHidden: boolean,
};
export type ListFactsData = {
readonly priority: PanelItemSettingData,
readonly assignee: string | null,
readonly assigneeLabel: string,
readonly badges: ListBadgeData[],
readonly words: string | null,
};
export type ListFilterGroupData = {
readonly title: string,
readonly choices: PageLinkData[],
readonly searchHint?: string,
};
export type ListFiltersData = {
readonly listHref: string,
readonly choices: PageLinkData[],
readonly search: ListSearchData | null,
readonly noneHere: PageNoticeData | null,
readonly filterLabel: string,
readonly removeLabel: string,
readonly clearHref: string,
readonly groups: ListFilterGroupData[],
readonly owners: ListOwnerFilterData | null,
};
export type ListFrameData = {
readonly title: string,
readonly actions: PageActionSetData,
readonly note: string | null,
readonly empty: PageNoticeData,
readonly itemComponent?: PageComponentData,
readonly topComponent?: PageComponentData,
readonly phoneTabs?: PhoneTabsData,
readonly forms: CreationFormData[],
readonly menu: MenuData | null,
readonly exampleHref: string | null,
};
export type ListGroupData = {
readonly key: string,
readonly section: string | null,
readonly label: string,
readonly detail: string | null,
readonly icon: Icon,
readonly mark: DriverMarkData | null,
readonly total: number,
readonly hiddenCount: number,
readonly isFolded: boolean,
readonly isGone: boolean,
readonly hasHead: boolean,
readonly menu: MenuData,
readonly handOver: PageActionData | null,
};
export type ListItemGroupData = {
readonly key: string,
readonly label: string,
readonly position: number,
readonly isFolded: boolean,
};
export type ListLandingData = {
readonly line?: string,
readonly sections: ReaderSectionData[],
readonly component?: PageComponentData,
};
export type ListOwnerChoiceData = {
readonly label: string,
readonly href: string,
readonly isCurrent: boolean,
readonly count: number,
readonly detail: string | null,
readonly icon: Icon | null,
readonly mark: DriverMarkData | null,
};
export type ListOwnerFilterData = {
readonly title: string,
readonly searchLabel: string,
readonly allLabel: string,
readonly choices: ListOwnerChoiceData[],
};
export type ListPageItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon | `${string}:${string}`,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type ListPageLayout<TRecord> = {
results: ListResultsData,
frame: ListFrameData,
landing: ListLandingData | null,
landingCards: WayData[],
filters: ListFiltersData,
dialogDraft: DialogDraftData | null,
pendingAction: PageActionData | null,
detail: ListDetailData | null,
selectedKey: string | null,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ListPagePagerData = {
readonly page: number,
readonly lastPage: number,
readonly first_page_url: string | null,
readonly prev_page_url: string | null,
readonly next_page_url: string | null,
readonly last_page_url: string | null,
};
export type ListResultsData = {
readonly items: ListPageItemData[],
readonly pager: ListPagePagerData,
readonly total: number,
readonly isBlank: boolean,
readonly sections: ListSectionData[],
readonly groups: ListGroupData[],
readonly found: string | null,
readonly hiddenGroupCount: number,
};
export type ListSearchData = {
readonly label: string,
readonly words: string,
readonly noMatch: string,
readonly clearLabel: string,
readonly parameter: string,
readonly href: string,
};
export type ListSectionData = {
readonly key: string,
readonly label: string,
readonly total: number,
readonly isRest: boolean,
readonly isFolding: boolean,
readonly isFolded: boolean,
readonly hiddenGroupCount: number,
};
export type ListedIntegration = {
readonly key: string,
readonly name: string,
readonly line: string,
readonly icon: Icon,
readonly needsUser: boolean,
readonly action: PageActionData | null,
};
export type LockedFile = {
readonly url: string,
readonly path: string,
readonly algorithm: string,
readonly digest: string,
};
export type LogLineData = {
readonly time: string | null,
readonly text: string,
};
export type LogSeverity = 'notice' | 'warning' | 'error';
export type LoggedExceptionData = {
readonly class: string,
readonly file: string,
readonly line: number,
readonly trace: string[],
};
export type LoginChallengeData = {
readonly url: string,
readonly code: string | null,
};
export type LoginFormData = {
readonly shouldRemember: boolean,
readonly email: string | null,
readonly password: string | null,
};
export type LoginPage = {
form: LoginFormData,
header: SetupHeaderData,
layout: SetupStepLayoutData,
emailLabel: string,
passwordLabel: string,
rememberLabel: string,
signingInLabel: string,
wrongNote: string,
throttledNote: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type LoginWaitData = {
readonly waitsFor: AccountLoginWait | null,
};
export type MachineCapacityData = {
readonly cores: number,
readonly memoryBytes: number,
readonly hasCpuShares: boolean,
readonly hasCpuQuota: boolean,
};
export type MachineDivision = {
readonly totalBytes: number,
readonly serviceBytes: number,
readonly freeBytes: number,
};
export type MachineLogin = {
readonly service: undefined,
readonly serviceName: string,
readonly address: string,
readonly code: string,
readonly number: number,
};
export type MachineMemory = {
readonly totalBytes: number,
readonly availableBytes: number,
readonly freeSwapBytes: number,
};
export type MarkdownBlock = {
readonly html: string | null,
readonly code: string | null,
readonly language: string | null,
readonly firstLine: number | null,
};
export type MeasureState = {
readonly point: undefined,
readonly state: HealthStatus,
readonly alert: undefined | null,
readonly lead: HealthMeasure | null,
readonly causes: HealthCauseData[],
};
export type MemoryGroup = 'journal' | 'agents' | 'tests' | 'projects' | 'other';
export type MenuActionData = {
type: string,
};
export type MenuButtonData = {
type: string,
onSelect: object | MenuSelectionData,
readonly key: string,
readonly label: string,
};
export type MenuConfirmData = {
type: string,
readonly key: string,
readonly prompt: string,
readonly consequence: string,
readonly items: TerminalMenuItemData[],
};
export type MenuData = {
readonly key: string,
readonly subject: string,
readonly groups: MenuGroupData[],
readonly forms: CreationFormData[],
readonly at?: string,
readonly heading?: string,
readonly source?: string,
readonly setting?: ReaderSettingData,
readonly readAgainOn?: string[],
};
export type MenuDetailsData = {
type: string,
readonly key: string,
readonly title: string,
readonly lines: string,
readonly height: number,
};
export type MenuFieldData = {
type: string,
readonly field: CreationFieldData,
readonly error: string | null,
};
export type MenuGroupData = {
readonly key: string,
readonly items: MenuItemData[],
};
export type MenuHeaderData = {
type: string,
readonly title: string,
readonly line: string | null,
readonly isDone: boolean,
};
export type MenuItemData = {
readonly key: string,
readonly label: string,
readonly icon: Icon | `${string}:${string}` | null,
readonly action: MenuActionData | null,
readonly items: MenuItemData[],
readonly disabledReason: string | null,
readonly dangerous: boolean,
readonly shortcut: string | null,
readonly display: MenuItemDisplay | null,
};
export type MenuItemDisplay = 'collapsed' | 'expanded' | 'wide-window';
export type MenuItemMark = 'chosen' | 'option' | 'ticked' | 'unticked' | 'done' | 'running' | 'waiting' | 'failed';
export type MenuKeyData = {
readonly key: string,
readonly input: string[],
readonly label: string,
readonly onSelect: MenuSelectionData,
};
export type MenuKeysData = {
type: string,
readonly keys: MenuKeyData[],
};
export type MenuListData = {
type: string,
readonly key: string,
readonly items: TerminalMenuItemData[],
readonly pageSize: number,
readonly isChoosable: boolean,
readonly repeatFor: string | null,
readonly hasLinesBelow: boolean,
};
export type MenuMarkData = {
type: string,
};
export type MenuNoticeData = {
type: string,
readonly notice: PageNoticeData,
readonly role: MenuRole,
};
export type MenuProgressData = {
type: string,
readonly key: string,
readonly label: string,
readonly done: number | string,
readonly total: number | string | null,
readonly showsPercent: boolean,
readonly started: string | null,
};
export type MenuReferenceData = {
readonly mark: string,
};
export type MenuReplyData = {
readonly opening: string,
readonly key: string,
readonly subject: string,
readonly status: MenuReplyStatus,
readonly menu: MenuData | null,
};
export type MenuReplyStatus = 'ready' | 'unavailable';
export type MenuRequest = {
readonly key: string,
readonly subject: string,
readonly actor: undefined,
};
export type MenuResponseData = {
readonly key: string,
readonly title: string,
readonly sections: undefined[],
readonly refreshAddress: string | null,
readonly values: Record<string, string>,
readonly bindings: MenuKeyData[],
readonly waitingText: string,
};
export type MenuRole = 'text' | 'muted' | 'accent' | 'cursor_line' | 'disabled' | 'good' | 'warning' | 'danger' | 'line';
export type MenuSelectionData = {
readonly type: string,
readonly values: Record<string, string>,
};
export type MenuSpaceData = {
type: string,
};
export type MenuStepData = {
readonly label: string,
readonly state: string,
};
export type MenuStepsData = {
type: string,
readonly key: string,
readonly steps: MenuStepData[],
};
export type MenuTabsData = {
type: string,
readonly key: string,
readonly tabItems: TerminalMenuItemData[],
readonly openKey: string,
};
export type MenuTarget = 'above' | 'open' | 'first';
export type MenuTextData = {
type: string,
readonly lines: string[],
readonly look: MenuTextLook,
};
export type MenuTextLook = 'plain' | 'lead' | 'greeting' | 'strong' | 'note' | 'boxed';
export type MessageFacts = {
readonly words: undefined,
readonly sender: MessageSender,
readonly features: MessageFeature[],
readonly actorId: string,
};
export type MessageFeature = 'reply' | 'needs_answer' | 'has_file';
export type MessageSender = 'user' | 'agent' | 'journal' | 'outside';
export type MessageShownConditionData = {
readonly senders: MessageSender[],
readonly features: MessageFeature[],
readonly key: string,
};
export type MessageWordConditionData = {
readonly words: string[],
readonly senders: MessageSender[],
readonly features: MessageFeature[],
readonly key: string,
};
export type MissingToolData = {
readonly name: string,
readonly listHref: string,
readonly similar: HelpToolLineData[],
};
export type Mount = {
readonly type: MountType | null,
readonly target: string,
readonly isReadOnly: boolean,
readonly subpath: string | null,
readonly source: string | null,
readonly folder: string | null,
};
export type MountConfigData = {
readonly Type: MountType,
readonly Source?: string,
readonly Target: string,
readonly ReadOnly: boolean,
readonly BindOptions?: BindOptionData,
readonly VolumeOptions?: VolumeOptionData,
};
export type MountSource = {
readonly name: string,
readonly innerFolder: string | null,
};
export type MountType = 'bind' | 'volume' | 'tmpfs';
export type NameSetupPage = {
firstNameLabel: string,
lastNameLabel: string,
firstName: string | null,
lastName: string | null,
saveHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type NativeSubagentData = {
readonly key: string,
readonly sessionDigest: string,
readonly occurrence: string,
readonly sequence: number,
readonly isStarted: boolean,
readonly name: string | null,
readonly model: string | null,
};
export type NativeSubagentIdentity = {
readonly occurrence: string,
readonly session: string,
};
export type NativeSubagentMessage = {
readonly child: NativeSubagentIdentity,
readonly isByChild: boolean,
readonly words: string,
};
export type NativeSubagentMessageData = {
readonly key: string,
readonly isByChild: boolean,
readonly words: string,
};
export type NativeSubagentReport = {
readonly title: string | null,
readonly work: string | null,
readonly currentTool: ToolType | null,
readonly result: string | null,
};
export type NativeSubagentSighting = {
readonly occurrence: string,
readonly session: string,
readonly isStarted: boolean,
readonly name: string | null,
};
export type NavigationCount = {
readonly count: number,
readonly waitsOnViewer: boolean,
readonly hint: string | null,
};
export type NavigationCountData = {
readonly count: number,
readonly waitsOnViewer: boolean,
readonly hint: string | null,
};
export type NavigationData = {
readonly items: NavigationItemData[],
readonly groups: NavigationGroupData[],
readonly places: NavigationPlaceData[],
};
export type NavigationGroupData = {
readonly key: string,
readonly label: string,
readonly icon: Icon | null,
};
export type NavigationItemData = {
readonly key: string,
readonly label: string,
readonly children: NavigationItemData[],
readonly isAtBottom: boolean,
readonly isCounted: boolean,
readonly isInSidebar: boolean,
readonly icon: Icon | `${string}:${string}`,
readonly url: string,
readonly entryUrl: string,
readonly group: string,
};
export type NavigationMark = 'running' | 'queued';
export type NavigationMatch = {
readonly length: number,
readonly keys: string[],
};
export type NavigationPlaceData = {
readonly key: string,
readonly group: string,
readonly holdsRows: boolean,
};
export type NavigationPosition = {
readonly sectionOrder: number,
readonly place: number,
};
export type NavigationRow = {
readonly label: string,
readonly icon: Icon | `${string}:${string}`,
readonly routeName: string,
readonly parameters: Record<string, string>,
readonly count: number | null,
readonly rows: NavigationRow[],
readonly mark: NavigationMark | null,
readonly hint: string | null,
};
export type NavigationRowAdditions = {
readonly above: NavigationRow[],
readonly under: NavigationRow[][],
readonly counts: number[],
};
export type NavigationRowData = {
readonly label: string,
readonly icon: Icon | `${string}:${string}`,
readonly url: string,
readonly count: number | null,
readonly rows: NavigationRowData[],
readonly mark: NavigationMark | null,
readonly hint: string | null,
};
export type NavigationSection = 'main' | 'work' | 'knowledge' | 'projects';
export type NewChild = {
readonly state: undefined,
readonly parent: undefined | null,
};
export type NewFrame = {
readonly type: string,
readonly data: Record<string, any>,
readonly parent: undefined | null,
};
export type NextStepData = {
readonly href: string | null,
readonly dialog: DialogReferenceData | null,
};
export type ObservedHookCall = {
readonly call: undefined,
readonly response: undefined,
readonly isSensitive: boolean,
readonly wasStopped: boolean,
};
export type OccurrenceConditionData = {
readonly key: string,
};
export type OpenAddressMenuActionData = {
readonly url: string,
type: string,
};
export type OpenSearchMenuActionData = {
type: string,
};
export type OpenedAsData = {
readonly key: string,
readonly recordId: string | null,
};
export type OpenedFileChangeData = {
readonly actorId: string,
readonly key: string,
readonly lines: string,
};
export type OutlineEntryData = {
readonly level: number,
readonly text: string,
readonly anchor: string,
};
export type OverviewText = {
readonly priority: number,
readonly heading: string,
readonly lines: string[],
};
export type OwnerGroup = 'mine' | 'subagents' | 'project' | 'other' | 'all';
export type OwnerGroupRank = 0 | 1 | 2 | 3 | 4;
export type PageActionData = {
key: string | null,
readonly label: string,
readonly icon: Icon | `${string}:${string}` | null,
readonly href: string | null,
readonly dialog: DialogReferenceData | null,
readonly options: PageActionData[],
readonly isDrafted: boolean,
readonly optionsLabel: string | null,
readonly only: string[],
readonly confirm: string | null,
readonly isDownload: boolean,
readonly isDangerous: boolean,
readonly disabledReason: string | null,
readonly confirmLine?: string,
readonly method: PageActionMethod,
readonly adds: AddedItemData | null,
readonly confirmLabel?: string,
readonly removes?: string[],
readonly opensOwnPage: boolean,
readonly isIconWhenNarrow: boolean,
};
export type PageActionMethod = 'get' | 'post';
export type PageActionSetData = {
readonly primary?: PageActionData,
readonly secondary: PageActionData[],
readonly menu?: PageMenuData,
};
export type PageAddress = {
readonly page: string,
readonly routeValues: Record<string, string>,
readonly query: Record<string, any>,
};
export type PageChange = {
readonly groups: string[],
};
export type PageComponentData = {
readonly owner: string | null,
readonly path: string,
};
export type PageLinkData = {
readonly label: string,
readonly href: string,
readonly isCurrent: boolean,
readonly count?: number,
readonly icon?: Icon | `${string}:${string}`,
};
export type PageMenuActionData = {
readonly page: PageActionData,
type: string,
};
export type PageMenuData = {
readonly label: string,
readonly actions: PageActionData[],
};
export type PageNoticeData = {
readonly icon: Icon,
readonly title: string,
readonly text: string | null,
};
export type PageObject = {
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PagePanelData = {
closeLabel: string,
backLabel: string,
widthLabel: string,
menu: MenuData | null,
readonly key: string,
readonly label: string,
readonly tabs: ChildScreenTabData[],
readonly openKey?: string,
readonly component?: PageComponentData,
readonly closeHref?: string,
readonly heading?: string,
readonly backHref?: string,
readonly hasCustomHeader?: boolean,
readonly recordHref?: string,
};
export type PaginatedDataCollection<TKey, TValue> = LengthAwarePaginator<TKey, TValue>;
export type PanelItemData = {
readonly group: ListItemGroupData | null,
readonly note: string | null,
readonly number: number | null,
readonly mark: PanelItemMarkData | null,
readonly aside: string | null,
readonly noteLine: string | null,
readonly version: string | null,
readonly hasEnded: boolean,
readonly noteTime: string | null,
readonly focus: PanelItemFocusData | null,
readonly lineHref: string | null,
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly icon: Icon | `${string}:${string}`,
readonly iconStatus: IconStatus | null,
readonly iconStatusLabel: string | null,
readonly contextMenu: MenuReferenceData | null,
readonly actions: PageActionData[],
readonly href: string | null,
readonly isUnread: boolean,
readonly lineType: string | null,
readonly section: string | null,
readonly ownerGroup: string | null,
readonly sharedWith: string | null,
readonly image: string | null,
readonly driverMark: DriverMarkData | null,
readonly detail: string | null,
readonly tag: string | null,
readonly openAction: PageActionData | null,
readonly isNaming?: boolean,
readonly facts: ListFactsData | null,
readonly lineSince: string | null,
};
export type PanelItemFocusData = {
readonly label: string,
readonly isWorking: boolean,
readonly since: string | null,
};
export type PanelItemMarkData = {
readonly driver: DriverMarkData,
readonly isDashed: boolean,
};
export type PanelItemSettingData = {
readonly title: string,
readonly mark: ReaderMark,
readonly label: string,
readonly level: number,
readonly menu: MenuReferenceData,
};
export type PanelListData = {
readonly items: PanelItemData[],
readonly keys: string[],
readonly olderCounts: Record<string, number>,
};
export type PasswordQuestionData = {
readonly id: string,
readonly title: string,
readonly action: string,
readonly passwordLabel: string,
readonly submit: string,
};
export type PasswordSetupPage = {
passwordLabel: string,
passwordHint: string,
creatingLabel: string,
createHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type PendingCode = {
readonly digest: string | null,
readonly expiresAt: string,
};
export type PendingExtensionChangeResource = {
readonly id: string,
readonly targetId: string,
readonly isCurrent: boolean,
readonly type: ExtensionChange,
readonly requestedAt: string,
readonly handedOverAt: string | null,
readonly stoppedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type PendingRequest = {
readonly text: string,
readonly at: string,
};
export type PendingSignInData = {
readonly userId: string,
readonly shouldRemember: boolean,
readonly startedAt: string,
};
export type PhoneTabsData = {
readonly label: string,
readonly beside: string,
readonly list: string,
};
export type PlaceRequest = {
readonly run: undefined,
readonly machine: string,
readonly type: ProcessType,
readonly command: string,
};
export type PlaceRoom = {
readonly machineId: string,
readonly places: number,
};
export type PlanFaultType = 'sequential' | 'without_condition' | 'skips_first_column';
export type Priority = 10 | 20 | 30 | 40;
export type ProcessActivityData = {
readonly minutesRunning: number,
readonly isOutputKnown: boolean,
readonly processorUse: ProcessorUse,
readonly minutesSilent: number | null,
};
export type ProcessAdditionData = {
readonly text: string,
readonly after: string | null,
};
export type ProcessFollower = {
readonly userId: string,
readonly processId: string,
readonly isOpen: boolean,
};
export type ProcessItemData = {
readonly id: string,
readonly name: string,
readonly type: string,
readonly icon: Icon,
readonly command: string,
readonly emptyText: string,
readonly lane: string | null,
readonly memory: ProcessMemoryData | null,
readonly facts: string,
readonly state: ProcessStateData,
readonly iconStatus: IconStatus,
readonly hasEnded: boolean,
readonly stop: PageActionData | null,
};
export type ProcessLane = 'short' | 'long' | 'outside' | 'elsewhere';
export type ProcessListData = {
readonly items: ProcessItemData[],
readonly slots: string,
readonly hasOlder: boolean,
readonly emptyText: string,
readonly openedId: string | null,
};
export type ProcessListFilter = 'pending' | 'all';
export type ProcessLocation = {
readonly processId: string,
readonly driver: string,
readonly actorId: string,
readonly runId: string,
readonly place: string | null,
readonly machineId: string | null,
};
export type ProcessMemory = {
readonly bytes: number,
readonly source: undefined,
readonly runCount: number,
};
export type ProcessMemoryData = {
readonly words: string,
readonly source: string,
};
export type ProcessMemoryNeed = {
readonly estimate: number,
readonly repeatKey: string | null,
readonly terminalActorId: string | null,
readonly worksInContainer: boolean,
};
export type ProcessOutputPage = {
processes: ProcessListData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ProcessPlace = {
readonly line: string,
readonly machineId: string,
};
export type ProcessProgress = {
readonly percentage: number,
readonly step: number,
};
export type ProcessProgressData = {
readonly percentage: number,
readonly step: number,
};
export type ProcessProgressListData = {
readonly progress: Record<string, ProcessProgressData>,
readonly memory: Record<string, ProcessMemoryData>,
readonly lines: Record<string, string>,
};
export type ProcessReadiness = {
readonly refusal: string | null,
readonly projectKey: string,
readonly place: ChosenPlace | null,
};
export type ProcessResource = {
readonly id: string,
readonly actorId: string,
readonly runId: string | null,
readonly toolCallId: string,
readonly stopperActorId: string | null,
readonly command: string,
readonly output: string | null,
readonly status: ProcessStatus,
readonly createdAt: string,
readonly updatedAt: string,
readonly name: string | null,
readonly exitCode: number | null,
readonly workingFolder: string | null,
readonly startedAt: string | null,
readonly stopRequestedAt: string | null,
readonly type: ProcessType,
readonly number: number | null,
readonly idleMinutes: number | null,
readonly stopReason: StopReason | null,
readonly source: ProcessSource,
readonly lookedAt: string | null,
readonly waitingSince: string | null,
readonly countedFrom: string | null,
};
export type ProcessReview = {
readonly startedAt: string | null,
readonly requestedAt: string | null,
readonly keptAt: string | null,
readonly unansweredSince: string | null,
readonly lookedAt: string | null,
};
export type ProcessSource = 'shell' | 'moved' | 'tool' | 'journal';
export type ProcessStage = 'queued' | 'starting' | 'running' | 'waiting' | 'stopping' | 'finished' | 'stopped';
export type ProcessStateData = {
readonly words: string,
readonly tone: StateTone,
readonly runningSince: string | null,
readonly elapsedMs: number | null,
readonly progress: ProcessProgressData | null,
};
export type ProcessStatus = 'queued' | 'running' | 'finished' | 'stopped';
export type ProcessStop = {
readonly requestedAt: string | null,
readonly failedAt: string | null,
readonly reason: StopReason | null,
};
export type ProcessSubjectResource = {
readonly id: string,
readonly processId: string,
readonly subject: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly root: ProcessResource | null,
};
export type ProcessType = 'test' | 'build' | 'server' | 'monitor' | 'command';
export type ProcessesPageLayout = {
processes: ProcessListData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ProcessesSettingsPage = {
processes: ProcessListData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ProcessorState = 'full' | 'free';
export type ProcessorTime = {
readonly total: number,
readonly idle: number,
};
export type ProcessorUse = 'working' | 'idle' | 'unknown';
export type PromptAnswer = {
readonly values: Record<string | number, any> | null,
readonly usedTokens: number | null,
readonly failure: PromptFailure | null,
};
export type PromptFailure = 'cut_off' | 'failed' | 'no_answer' | 'invalid_answer' | 'timed_out' | 'container_failed' | 'sign_in_refused';
export type ProviderTrouble = 'overloaded' | 'too_many_requests' | 'unreachable' | 'silent';
export type PublicationDelivery = {
readonly requestNumber: number,
readonly mode: PublicationMode,
};
export type PublicationMode = 'automatically' | 'by_hand';
export type PublicationPath = {
readonly root: PublicationRoot,
readonly relative: string,
};
export type PublicationRequest = {
readonly actor: undefined,
readonly mode: PublicationMode,
};
export type PublicationReviewData = {
readonly agents: AgentChangesData[],
readonly upToDate: string,
readonly publish: PageActionData | null,
readonly openedFile?: OpenedFileChangeData,
};
export type PublicationRoot = 'driver_home';
export type PublicationSnapshot = {
readonly actorId: string,
readonly digest: string,
readonly files: PublishedFileData[],
};
export type PublicationVersionResource = {
readonly id: string,
readonly publicationId: string,
readonly number: number,
readonly digest: string,
readonly files: PublishedFileData[],
readonly createdAt: string,
readonly updatedAt: string,
readonly root: AgentPublicationResource | null,
};
export type PublishedFileChangeData = {
readonly key: string,
readonly path: string,
readonly change: string,
readonly size: string,
};
export type PublishedFileData = {
readonly destination: string,
readonly digest: string,
readonly bytes: number,
};
export type PublishedInstructionFile = {
readonly texts: Record<string, string>,
};
export type QueuedAgentData = {
readonly actorId: string,
readonly nativeKey: string | null,
readonly subject: string,
readonly minutesWaiting: number,
};
export type ReadQuestionData = {
readonly command: string,
readonly dialect: ShellDialect,
readonly learned: Record<string, string[]>,
};
export type ReaderActionsData = {
readonly actions: PageActionData[],
readonly forms: CreationFormData[],
};
export type ReaderAdditionData = {
readonly fields: ReaderFieldData[],
readonly sections: ReaderSectionData[],
readonly pills: ReaderPillData[],
readonly leadingActions: PageActionData[],
readonly subtitle?: string,
readonly textPart?: ReaderTextPartData,
readonly sectionPart?: ReaderSectionPartData,
};
export type ReaderChoiceData = {
readonly label: string,
readonly action: PageActionData,
readonly isCurrent: boolean,
readonly level: number | null,
readonly line: string | null,
};
export type ReaderFieldData = {
readonly label: string,
readonly value: string,
readonly isCopyable: boolean,
readonly isTime: boolean,
readonly href?: string,
readonly change?: FieldChangeData,
readonly isDayTime?: boolean,
};
export type ReaderLineData = {
readonly text: string,
readonly note?: string,
readonly action?: PageActionData,
readonly line?: string,
readonly usage?: UsageData,
readonly href?: string,
readonly time?: string,
readonly facts?: ListFactsData,
};
export type ReaderMark = 'priority' | 'complexity';
export type ReaderNoticeData = {
readonly isDanger: boolean,
readonly title: string,
readonly text: string,
readonly action?: PageActionData,
readonly code?: CodeBlockData,
readonly footnote?: string,
};
export type ReaderOutlineData = {
readonly title: string,
readonly entries: OutlineEntryData[],
};
export type ReaderPillData = {
readonly title: string,
readonly actions: PageActionData[],
readonly value: string | null,
readonly detail: string | null,
readonly icon: Icon | null,
readonly mark: DriverMarkData | null,
readonly emptyLabel: string | null,
};
export type ReaderSectionData = {
readonly title: string,
readonly lines: ReaderLineData[],
readonly count?: number,
};
export type ReaderSectionPartData = {
readonly component: PageComponentData,
readonly link: string | null,
readonly actionKey: string,
};
export type ReaderSettingData = {
readonly title: string,
readonly choices: ReaderChoiceData[],
readonly mark: ReaderMark | null,
readonly isSwitch: boolean,
readonly lockedBy: string | null,
};
export type ReaderStateData = {
readonly label: string,
readonly tone: StateTone,
readonly href: string | null,
};
export type ReaderTextPartData = {
readonly title: string,
readonly count: number,
readonly textComponent: PageComponentData,
readonly listComponent: PageComponentData,
readonly actionKey: string,
};
export type ReaderTitleExtensionData = {
readonly component: PageComponentData,
};
export type ReadingArticleData = {
readonly title: string,
readonly blocks: ReadingBlockData[],
readonly outline: OutlineEntryData[],
readonly chapter: string | null,
readonly summary: string | null,
readonly related: ReadingLinkData[],
readonly previous: ReadingLinkData | null,
readonly next: ReadingLinkData | null,
};
export type ReadingBlockData = {
readonly html: string | null,
readonly note: string | null,
readonly fold: ReadingFoldData | null,
readonly codes: ReadingCodeData[],
};
export type ReadingChapterData = {
readonly label: string,
readonly pages: ReadingLinkData[],
readonly href: string | null,
readonly count: number | null,
readonly isOpen: boolean,
readonly mark: ReadingMark | null,
readonly heading?: string,
};
export type ReadingCodeData = {
readonly label: string | null,
readonly code: string,
readonly language: string | null,
};
export type ReadingContentsData = {
readonly chapters: ReadingChapterData[],
readonly sections: ReadingSectionData[],
readonly overview: ReadingChapterData | null,
readonly chaptersLabel: string | null,
readonly hasNames: boolean,
};
export type ReadingCount = 'compared' | 'different' | 'php_microseconds' | 'program_microseconds';
export type ReadingFoldData = {
readonly label: string,
readonly blocks: ReadingBlockData[],
};
export type ReadingHitData = {
readonly title: string,
readonly href: string,
readonly excerpt: string | null,
readonly owner: string | null,
readonly isName: boolean,
};
export type ReadingHitGroupData = {
readonly label: string,
readonly hits: ReadingHitData[],
};
export type ReadingLinkData = {
readonly label: string,
readonly href: string,
readonly icon: Icon | null,
readonly note: string | null,
readonly mark: ReadingMark | null,
};
export type ReadingMark = 'new' | 'writing' | 'planned';
export type ReadingPageLayout = {
title: string,
isFullScreen: boolean,
name: string,
back: ReadingLinkData | null,
contents: ReadingContentsData | null,
searchLabel: string | null,
article: ReadingArticleData | null,
bar: PageComponentData | null,
contentsEditor: PageComponentData | null,
mainComponent: PageComponentData | null,
hitGroups?: ReadingHitGroupData[],
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ReadingSectionData = {
readonly label: string,
readonly href: string,
readonly icon: Icon,
readonly isCurrent: boolean,
};
export type ReceivedReport = {
readonly token: string,
readonly report: string,
};
export type ReceivedSignal = {
readonly segment: string,
readonly token: string,
readonly signal: ShellSegmentSignal,
readonly exitCode: number,
readonly at: number,
};
export type ReceiverChoiceData = {
readonly value: string,
readonly label: string,
readonly isChosen: boolean,
readonly detail: string | null,
readonly icon: Icon | null,
readonly mark: DriverMarkData | null,
readonly isAgent: boolean,
};
export type ReceiverGroupData = {
readonly title: string,
readonly choices: ReceiverChoiceData[],
};
export type RecordAccountUsageData = {
readonly usedTokens: number,
};
export type RecordActionsData = {
readonly actions: PageActionData[],
readonly primaryActions: PageActionData[],
readonly forms: CreationFormData[],
readonly delete: PageActionData | null,
};
export type RecordAgentSessionData = {
readonly driver: string,
readonly providerSessionId: string,
readonly driverImage: DriverImageData | null,
readonly accountId: string | null,
};
export type RecordEditorPageLayout = {
text: EditorTextData,
textFields: EditorFieldsData,
textAddress: EditorAddressData,
shipped: ShippedStateData | null,
titleExtensions: ReaderTitleExtensionData[],
title: string,
panels: ChildScreenTabData[],
quotePanel: ChildScreenTabData | null,
wordsOffers: TextWordsOfferData[],
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type RecordFileChangesData = {
readonly changes: FileChangeData[],
readonly call: string | null,
readonly id: string | null,
};
export type RecordNameData = {
readonly label: string,
readonly href: string | null,
};
export type RecordProviderBusyData = {
readonly isBusy: boolean,
};
export type RecordReaderData = {
readonly title: string,
readonly icon?: Icon | `${string}:${string}`,
readonly meta?: string,
readonly subtitle?: string,
readonly facts: string[],
readonly contextMenu: MenuReferenceData | null,
readonly menu: MenuData | null,
readonly fields: ReaderFieldData[],
readonly settings: ReaderSettingData[],
readonly pills: ReaderPillData[],
readonly body?: string,
readonly bodyHtml?: string,
readonly textBlocks: TextBlockData[],
readonly sections: ReaderSectionData[],
readonly factSections: ReaderSectionData[],
readonly notices: ReaderNoticeData[],
readonly outline?: ReaderOutlineData,
readonly emptyText?: string,
readonly foldedFacts?: string,
readonly iconStatus?: IconStatus,
readonly state?: ReaderStateData,
readonly bodyTitle?: string,
readonly leadingSection?: ReaderSectionData,
readonly hasFoldedBody: boolean,
readonly badge: BadgeData | null,
readonly titleLine?: string[],
readonly image: string | null,
};
export type RecordReceiversData = {
readonly title: string,
readonly line: string | null,
readonly searchLabel: string,
readonly groups: ReceiverGroupData[],
readonly emptyLabel: string,
readonly action: string,
readonly takesSeveral: boolean,
readonly submitLabel: string | null,
readonly clearLabel: string | null,
readonly keepLabel: string | null,
readonly field: string,
readonly searchesServer: boolean,
readonly note: string | null,
readonly section: ShareSectionData | null,
};
export type RecordServedRequestData = {
readonly method: string,
readonly path: string,
readonly status: number,
readonly durationMs: number,
readonly requestHeaders: string | null,
readonly requestBody: string | null,
readonly responseHeaders: string | null,
readonly responseBody: string | null,
readonly type: ServedRequestType,
};
export type RecordSetupProgressData = {
readonly change: SetupRunChange,
readonly stage: number,
};
export type RecordShareResource = {
readonly id: string,
readonly actorId: string,
readonly recordId: string,
readonly audienceId: string,
readonly recordType: string,
readonly audienceType: AudienceType,
readonly createdAt: string,
readonly updatedAt: string,
};
export type RecordShellSegmentRunsData = {
readonly runs: ShellSegmentRunData[],
};
export type RecordShellSegmentSignalData = {
readonly signal: ShellSegmentSignal,
readonly at: number,
readonly exitCode: number,
};
export type RecordSystemLogEntryData = {
readonly severity: LogSeverity,
readonly message: string,
readonly source: string | null,
readonly data: string | null,
readonly exception: LoggedExceptionData | null,
};
export type RecordTransferResource = {
readonly id: string,
readonly actorId: string,
readonly recordId: string,
readonly giverActorId: string,
readonly receiverActorId: string,
readonly recordType: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type RecordUsageLimitsData = {
readonly usageLimits: UsageLimitData[],
readonly subscription?: string,
};
export type RecordedMessageData = {
readonly number: number,
readonly recordedAt: string,
readonly type: RecordedType,
readonly class: string,
readonly values: Record<string, any>,
readonly cause: number | null,
readonly actorId: string | null,
readonly stored: string | null,
};
export type RecordedType = 'command' | 'event' | 'refusal' | 'done_again' | 'end' | 'step_ended' | 'job_queued' | 'job_ended';
export type Redirect = {
readonly type: RedirectType,
readonly descriptor: number | null,
readonly target: Argument,
readonly span: undefined,
readonly hereDocument: HereDocument | null,
};
export type RedirectType = '&>>' | '<<<' | '<<-' | '&>' | '>>' | '>|' | '<&' | '>&' | '<>' | '<<' | '<' | '>';
export type RefusedCommandData = {
readonly program: string,
readonly words: string[],
readonly reason: string,
readonly option: string | null,
readonly optionValue: string | null,
readonly operandContains: string | null,
readonly key: string | null,
readonly shared: SharedRefusalData | null,
readonly unlessOptions: string[],
};
export type RemoteAccount = {
readonly id: string,
readonly name: string,
readonly login: string,
};
export type RemovedTextResource = {
readonly id: string,
readonly actorId: string,
readonly key: string,
readonly createdAt: string,
readonly updatedAt: string,
};
export type Reply = object;
export type ReportedConfig = {
readonly image: string,
readonly command: string[],
readonly workingFolder: string | null,
readonly labels: Record<string, string>,
};
export type ReportedContainer = {
readonly name: string,
readonly service: string,
readonly number: number,
readonly state: string,
readonly startedAt: string,
readonly restarts: number,
readonly health: string | null,
};
export type ReportedMemory = {
readonly totalBytes: number,
readonly isShort: boolean,
};
export type RepositoryAddress = {
readonly host: string,
readonly owner: string,
readonly name: string,
};
export type RepositoryLink = {
readonly address: RepositoryAddress,
readonly revision: RepositoryRevision | null,
};
export type RepositoryRefs = {
readonly commit: string,
readonly versions: RepositoryVersion[],
};
export type RepositoryRevision = {
readonly type: RevisionType,
readonly name: string,
};
export type RepositoryVersion = {
readonly name: string,
readonly commit: string,
};
export type RequestActorData = {
readonly name: string,
readonly type: string,
readonly href: string,
};
export type RequestLogData = {
readonly items: RequestLogItemData[],
readonly timeLabel: string,
readonly requestLabel: string,
readonly statusLabel: string,
readonly durationLabel: string,
readonly emptyText: string,
};
export type RequestLogEntryPage = {
requestLogEntry: RequestLogEntryPanelData,
requestLog: RequestLogData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type RequestLogEntryPanelData = {
readonly entry: RequestLogEntryResource,
readonly methodLabel: string,
readonly pathLabel: string,
readonly statusLabel: string,
readonly durationLabel: string,
readonly timeLabel: string,
readonly actorLabel: string,
readonly noActor: string,
readonly actor: RequestActorData | null,
readonly contents: LabelledTextData[],
};
export type RequestLogEntryResource = {
readonly id: string,
readonly actorId: string | null,
readonly method: string,
readonly path: string,
readonly status: number,
readonly durationMs: number,
readonly createdAt: string,
readonly requestHeaders: string | null,
readonly requestBody: string | null,
readonly responseHeaders: string | null,
readonly responseBody: string | null,
};
export type RequestLogItemData = {
readonly entry: RequestLogEntryResource,
readonly actorName: string,
readonly href: string,
readonly isOpen: boolean,
};
export type RequestLogPageLayout = {
requestLog: RequestLogData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type RequestLogSettingsPage = {
requestLog: RequestLogData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ResourceChoiceData = {
readonly key: string,
readonly chosen: number | null,
readonly least: number,
readonly most: number,
readonly step: number,
};
export type ResourceCountsData = {
readonly memory: number,
readonly agents: number,
readonly commands: number,
};
export type ResourceDivisionData = {
readonly total: number,
readonly services: number,
readonly free: number,
readonly agents: number,
};
export type ResourcesData = {
readonly isServer: boolean,
readonly computer: number,
readonly cores: number,
readonly containerCores: number,
readonly current: number,
readonly calculated: number,
readonly comfortable: number | null,
readonly total: ResourceChoiceData,
readonly agentMemory: ResourceChoiceData,
readonly agents: ResourceChoiceData,
readonly commands: ResourceChoiceData,
readonly shortCommands: ResourceChoiceData,
readonly shortPerLong: number,
readonly waitsForMemory: boolean,
readonly waitsForProcessor: boolean,
readonly divisions: ResourceDivisionData[],
readonly counts: ResourceCountsData[],
readonly servicesInUse: number | null,
readonly agentsInUse: number | null,
readonly canResizeDocker: boolean,
readonly projects: string[],
};
export type ResourcesSettingsPage = {
resources: ResourcesData | null | ResourcesData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ReviewedPage = {
readonly id: string,
readonly record: undefined,
readonly fingerprint: string,
readonly address: LinkAddress,
readonly manifest: string,
readonly digest: string,
readonly bytes: number,
readonly title: string,
};
export type RevisionType = 'branch' | 'tag' | 'commit';
export type RoutedPage = {
readonly routeName: string,
readonly parameters: Record<string, string>,
};
export type RunCompaction = 'none' | 'stands_still' | 'beside_work';
export type RunParticipant = {
readonly actorId: string,
readonly recordId: string,
};
export type RunTextPieceData = {
readonly textId: string,
readonly index: number,
readonly words: string,
readonly writtenAt: string | null,
};
export type RunningProcessData = {
readonly processId: string,
readonly actorId: string,
readonly name: string,
readonly activity: ProcessActivityData,
readonly lastLine: string | null,
readonly number: number | null,
};
export type SavedKeyLinkData = {
readonly name: string,
readonly href: string,
};
export type ScanSetupPage = {
keyLine: string,
codeLabel: string,
checkingLabel: string,
qrCodeSvg: string,
keyGroups: string[],
confirmHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ScratchFolder = {
readonly volume: VolumeInspectionData,
readonly snapshot: FolderSnapshot,
readonly isInUse: boolean,
};
export type ScratchVolumeResource = {
readonly id: string,
readonly actorId: string,
readonly generation: string,
readonly createdAt: string,
readonly updatedAt: string,
readonly format: number,
};
export type ScreenRead = {
readonly isOpen: boolean,
readonly painted: string | null,
};
export type ScriptReply = {
readonly exitCode: number,
readonly stdout: string | null,
readonly stderr: string | null,
readonly isHeld: boolean,
};
export type ScrollListData = {
readonly title: string,
readonly items: ReaderLineData[],
};
export type SealPaths = {
readonly restored: string[],
readonly watched: string[],
readonly folders: string[],
readonly reading: string,
};
export type SealedKey = {
readonly reference: string,
readonly from: string,
};
export type SearchChatData = {
readonly value: string,
readonly label: string,
readonly agent: string | null,
readonly mark: DriverMarkData | null,
readonly isOpen: boolean,
};
export type SearchFilters = {
readonly words: string,
readonly matching: SearchMatching,
readonly in: undefined | null,
readonly writerIds: string[] | null,
readonly leftOutWriterIds: string[] | null,
readonly after: string | null,
readonly before: string | null,
};
export type SearchFoundData = {
readonly key: string,
readonly address: string,
readonly place: string,
readonly placeIcon: Icon | `${string}:${string}` | null,
readonly writer: SearchPersonData | null,
readonly writtenAt: string | null,
readonly sentence: string,
readonly words: string[],
readonly contextMenu: MenuReferenceData | null,
};
export type SearchMatch = {
readonly attribute: string,
readonly lineNumber: number,
readonly line: string,
readonly section: number | null,
readonly part: SearchPart | null,
readonly writing: SearchWriting | null,
};
export type SearchMatching = 'phrase' | 'all' | 'any';
export type SearchOffer = 'all-words' | 'any-word' | 'without-date' | 'cleared';
export type SearchOfferData = {
readonly type: SearchOffer,
readonly count: number,
readonly isCountCapped: boolean,
};
export type SearchPart = {
readonly id: string,
readonly number: number,
readonly writerId: string,
readonly writtenAt: string,
};
export type SearchPersonData = {
readonly name: string,
readonly mark: DriverMarkData | null,
};
export type SearchQuery = {
readonly words: string,
readonly limit: number,
readonly type: string | null,
readonly attribute: string | null,
readonly recordId: string | null,
readonly viewer: undefined | null,
readonly owner: undefined | null,
readonly matching: SearchMatching,
readonly writerIds: string[] | null,
readonly after: string | null,
readonly before: string | null,
readonly leftOutWriterIds: string[] | null,
};
export type SearchResultData = {
readonly key: string,
readonly title: string,
readonly line: string | null,
readonly address: string,
readonly contextMenu: MenuReferenceData | null,
readonly icon: Icon | `${string}:${string}` | null,
readonly sort: string | null,
readonly isNaming: boolean,
};
export type SearchTerms = {
readonly words: string,
readonly matching: SearchMatching,
readonly writerIds: string[] | null,
readonly after: string | null,
readonly before: string | null,
readonly leftOutWriterIds: string[] | null,
};
export type SearchToolHit = {
readonly record: string | null,
readonly title: string | null,
readonly href: string | null,
readonly messages: number,
readonly matches: SearchToolMatch[],
};
export type SearchToolMatch = {
readonly line: string,
readonly message: string | null,
readonly from: string | null,
readonly at: string | null,
};
export type SearchWriterData = {
readonly value: string,
readonly name: string,
readonly chat: string | null,
readonly mark: DriverMarkData | null,
readonly isViewer: boolean,
readonly isAgent: boolean,
};
export type SearchWriting = {
readonly writerId: string | null,
readonly writtenAt: string,
};
export type SearchedMoment = {
readonly first: string,
readonly last: string,
};
export type SearchedPage = {
readonly title: string,
readonly text: string,
readonly href: string,
readonly owner: string | null,
};
export type SecondJournal = {
readonly name: string,
readonly folder: string,
readonly runningFor: string,
};
export type SectionLinkData = {
readonly label: string,
readonly href: string,
readonly isCurrent: boolean,
readonly needsUser: boolean,
};
export type SectionLinkGroupData = {
readonly label: string,
readonly links: SectionLinkData[],
};
export type SegmentEffect = {
readonly actions: Action[],
readonly unresolved: UnresolvedReason[],
readonly tools: string[],
readonly isReadOnly: boolean,
};
export type ServedRequestType = 'page' | 'program' | 'poll';
export type ServedTime = {
readonly seconds: number,
readonly slowest: HealthCauseData[],
};
export type ServiceLogData = {
readonly container: string,
readonly lines: LogLineData[],
readonly note: string | null,
};
export type ServiceLogPage = {
serviceLog?: ServiceLogData,
services: ServicesData,
agentServices?: AgentServicesData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ServicesData = {
readonly engine: EngineServiceItemData[],
readonly reportedAt: string | null,
readonly staleNotice: string | null,
readonly labels: ServicesLabelsData,
};
export type ServicesLabelsData = {
readonly engineTab: string,
readonly agentsTab: string,
readonly service: string,
readonly status: string,
readonly health: string,
readonly since: string,
readonly restarts: string,
readonly cpu: string,
readonly memory: string,
readonly container: string,
readonly purpose: string,
readonly reported: string,
readonly copyLog: string,
readonly emptyLog: string,
};
export type ServicesPageLayout = {
services: ServicesData,
agentServices?: AgentServicesData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type ServicesSettingsPage = {
services: ServicesData,
agentServices?: AgentServicesData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SessionVersionData = {
readonly version: number,
};
export type SettingBounds = {
readonly least: number | null,
readonly most: number | null,
};
export type SettingChoiceData = {
readonly value: string,
readonly label: string,
};
export type SettingData = {
resetLabel: string,
readonly key: string,
readonly label: string,
readonly description: string,
readonly group: SettingGroup,
readonly type: SettingType,
readonly value: string | number | boolean | number[],
readonly default: string | number | boolean | number[],
readonly defaultText: string,
readonly unit: string | null,
readonly isChanged: boolean,
readonly choices: SettingChoiceData[],
};
export type SettingGroup = 'system' | 'resources' | 'storage' | 'health' | 'system-log' | 'request-log' | 'processes' | 'services' | 'extensions' | 'domain' | 'disposable-agents' | 'developer' | 'appearance';
export type SettingGroupData = {
readonly key: string,
readonly title: string,
readonly line: string | null,
readonly settings: SettingData[],
readonly settingsLabel: string | null,
readonly groups: SettingGroupData[],
readonly back: PageLinkData | null,
readonly isHeadless: boolean,
};
export type SettingGroupPageLayout = {
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SettingSearchSectionData = {
readonly title: string,
readonly groupLabel: string,
readonly href: string,
readonly settings: SettingData[],
readonly domainSwitch?: DomainSwitchData,
};
export type SettingType = 'text' | 'number' | 'switch' | 'list' | 'choice';
export type SettingValueResource = {
readonly id: string,
readonly key: string,
readonly value: string | number | boolean | number[],
readonly createdAt: string,
readonly updatedAt: string,
};
export type SettingsPage = {
version: VersionData,
setups: SetupsData,
danger: DangerSectionData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SettingsPageLayout = {
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SetupActionData = {
readonly label: string,
readonly href: string | null,
readonly dialog: DialogReferenceData | null,
};
export type SetupHeaderData = {
readonly title: string,
readonly stage: number | null,
readonly stageCount: number,
readonly skip?: SetupActionData,
};
export type SetupOptionData = {
readonly choice: string,
readonly icon: Icon,
readonly title: string,
readonly line: string,
readonly href: string | null,
readonly dialog: DialogReferenceData | null,
};
export type SetupRunChange = 'step' | 'skip' | 'complete' | 'restart';
export type SetupRunResource = {
readonly id: string,
readonly actorId: string,
readonly setup: string,
readonly status: SetupRunStatus,
readonly stage: number,
readonly statusChangedAt: string,
readonly completedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type SetupRunStatus = 'not_started' | 'in_progress' | 'completed' | 'skipped' | 'restarted';
export type SetupStepLayoutData = {
readonly title: string,
readonly line: string | null,
readonly back?: SetupActionData,
readonly primary?: SetupActionData,
readonly options: SetupOptionData[],
readonly isCentred: boolean,
readonly isWide: boolean,
readonly isFinished: boolean,
};
export type SetupStepPageLayout = {
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SetupWhereData = {
readonly terminals: TerminalProgramData[],
readonly elsewhere: ElsewhereCardData,
readonly terminalHref: string,
readonly elsewhereHref: string,
readonly lookAround: SetupActionData,
};
export type SetupsData = {
readonly title: string,
readonly items: ListPageItemData[],
};
export type ShapeObject = {
readonly type: string,
readonly name: string,
readonly table: string,
readonly definition: string,
};
export type ShareAddressData = {
readonly address: string | null,
readonly tunnels: ShareTunnelData[],
readonly restriction: string | null,
readonly setUpHref: string | null,
};
export type ShareLifetime = 0 | 1 | 7 | 30 | 90;
export type ShareSectionData = {
readonly component: PageComponentData,
readonly content: JournalData,
readonly label: string,
readonly line: string,
readonly icon: Icon,
readonly activeUntil: string | null,
readonly isUnderWay: boolean,
};
export type ShareTunnelData = {
readonly key: string,
readonly name: string,
readonly icon: Icon,
readonly state: string,
readonly action: PageActionData | null,
readonly opens: string | null,
readonly caution: string | null,
};
export type SharedCopyResource = {
readonly id: string,
readonly recordId: string,
readonly ownerActorId: string,
readonly recordType: string,
readonly sourceFingerprint: string,
readonly origin: string,
readonly door: string,
readonly writerRules: string,
readonly safetyNumber: number,
readonly manifestHash: string,
readonly bytes: number,
readonly digest: string,
readonly approvedAt: string | null,
readonly removeAfter: string | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly title: string | null,
};
export type SharedFiles = {
readonly key: string,
readonly areOwn: boolean,
};
export type SharedLinkEndData = {
readonly isEnded: boolean,
readonly generation: number,
};
export type SharedLinkEndReason = 'ended' | 'expired' | 'record_gone' | 'account_gone' | 'updated' | 'address_left' | 'switched_off';
export type SharedLinkIssue = {
readonly copyId: string,
readonly manifestHash: string,
readonly keyDigest: string,
readonly key: string,
readonly lifetime: ShareLifetime,
readonly generation: number,
readonly operationId: string,
readonly passwordDigest: string | null,
};
export type SharedLinkLeaseResource = {
readonly id: string,
readonly leasedUntil: string | null,
readonly origin: string | null,
readonly door: string | null,
readonly viewerBuild: string | null,
readonly writerRules: string | null,
readonly oldestSafeCopy: number | null,
readonly types: Record<string | number, any> | null,
readonly revision: number,
readonly createdAt: string,
readonly updatedAt: string,
};
export type SharedLinkReceiptData = {
readonly operationId: string,
readonly generation: number,
readonly origin: string,
readonly expiresAt: string | null,
readonly asksPassword: boolean,
};
export type SharedLinkResource = {
readonly id: string,
readonly recordId: string,
readonly issuerActorId: string,
readonly copyId: string | null,
readonly operationId: string,
readonly recordType: string,
readonly generation: number,
readonly keyDigest: string | null,
readonly keyReference: string | null,
readonly passwordDigest: string | null,
readonly neverEnds: boolean,
readonly expiresAt: string | null,
readonly operationDigest: string,
readonly receipt: Record<string | number, any>,
readonly issuedAt: string,
readonly endedAt: string | null,
readonly endReason: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type SharedLinkStateData = {
readonly origin: string,
readonly endsAt: string | null,
readonly asksPassword: boolean,
readonly canBeShown: boolean,
readonly isBehind: boolean,
};
export type SharedLinkUpdate = {
readonly copyId: string,
readonly manifestHash: string,
readonly generation: number,
readonly operationId: string,
};
export type SharedPageSectionData = {
readonly type: string,
readonly id: string,
readonly awaitsPublishing: boolean,
readonly isOff: boolean,
readonly previewHref: string,
readonly addressNote: string | null,
readonly address: ShareAddressData,
readonly generation: number,
readonly link: SharedLinkStateData | null,
readonly issueHref: string,
readonly showHref: string,
readonly updateHref: string,
readonly endHref: string,
};
export type SharedPreviewData = {
readonly copyId: string,
readonly manifest: string,
readonly html: string,
readonly text: string,
readonly omissions: string[],
readonly origin: string,
};
export type SharedRefusalData = {
readonly text: string,
readonly items: string[],
readonly reasons: string[],
};
export type ShellCallProgress = {
readonly segments: ShellSegmentTime[],
};
export type ShellData = {
readonly searchLabel: string,
readonly searchResultsLabel: string,
readonly noResultsLabel: string,
readonly expandSidebar: string,
readonly collapseSidebar: string,
readonly pagesLabel: string,
readonly ownerLabel: string,
readonly memberLabel: string,
readonly reconnecting: string,
readonly retry: string,
readonly journalMenu: MenuData,
readonly menu: ShellMenuData,
readonly menuOwners: string[],
readonly projectFolders: string[],
};
export type ShellDialect = 'bash' | 'zsh' | 'sh';
export type ShellLine = {
readonly source: string,
readonly outcome: LineOutcome,
readonly segments: CommandSegment[],
readonly compoundRedirects: undefined[],
readonly actions: Action[],
readonly isKnown: boolean,
readonly isReadOnly: boolean,
readonly changesFiles: boolean,
readonly isSingleCommand: boolean,
readonly hasTokens: boolean,
readonly unfilledTokens: string[],
readonly changesFilesInContainer: boolean,
};
export type ShellMenuData = {
readonly label: string,
readonly moreActionsFor: string,
readonly openPage: string,
readonly loading: string,
readonly empty: string,
readonly unavailable: string,
readonly failed: string,
readonly back: string,
};
export type ShellSegmentRunData = {
readonly segment: string,
readonly startedAt: number,
readonly stoppedAt: number | null,
readonly exitCode: number,
};
export type ShellSegmentSignal = 'started' | 'stopped';
export type ShellSegmentTime = {
readonly id: string,
readonly callId: string,
readonly text: string,
readonly startedAt: number | null,
readonly stoppedAt: number | null,
readonly exitCode: number | null,
readonly isOfNative: boolean,
readonly isOfJournal: boolean,
};
export type ShippedCommands = {
readonly reset: string,
readonly keep: string,
readonly takeBack: string,
};
export type ShippedLineData = {
readonly text: string,
readonly isDifferent: boolean,
};
export type ShippedModelListData = {
readonly models: string[],
};
export type ShippedPartData = {
readonly part: string,
readonly label: string,
readonly summary: string,
readonly mine: ShippedRunData[],
readonly original: ShippedRunData[],
readonly hasNewVersion: boolean,
readonly take: PageActionData | null,
readonly keep: PageActionData | null,
};
export type ShippedPartValueData = {
readonly part: string,
readonly value: string,
};
export type ShippedPartsData = {
readonly parts: string[],
};
export type ShippedRunData = {
readonly lines: ShippedLineData[],
readonly foldedLabel: string | null,
};
export type ShippedStateData = {
readonly isNewVersion: boolean,
readonly mark: string,
readonly viewLabel: string,
readonly mineLabel: string,
readonly originalLabel: string,
readonly staysLabel: string,
readonly reset: PageActionData | null,
readonly take: PageActionData | null,
readonly keep: PageActionData | null,
};
export type ShippedVersion = {
readonly key: string,
readonly parts: Record<string, string>,
};
export type ShortLivedContainer = {
readonly start: ContainerStart,
readonly secondsLimit: number,
readonly dockerfile: string | null,
readonly goesOn: unknown | null,
};
export type ShortStepDialog = {
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type ShownProcessData = {
readonly processId: string,
readonly isOver: boolean,
readonly progress: ProcessProgressData | null,
readonly memory: ProcessMemoryData | null,
readonly addition: ProcessAdditionData | null,
};
export type SignActorPresenceData = {
readonly at: string,
};
export type SignIn = {
readonly key: string,
readonly details: SignInDetails,
readonly isKeyShared: boolean,
readonly origin: SignInOrigin,
};
export type SignInAnswers = {
readonly values: Record<string, string>,
};
export type SignInDetails = {
readonly username: string | null,
readonly server: string | null,
readonly address: string | null,
};
export type SignInFieldData = {
readonly name: string,
readonly label: string,
readonly type: SignInFieldType,
readonly note: string | null,
readonly laterStep: SignInStepData | null,
};
export type SignInFieldType = 'text' | 'password' | 'key';
export type SignInFormData = {
readonly fields: SignInFieldData[],
readonly pastedKeyFields: SignInFieldData[],
readonly storeHref: string,
readonly keyPicker: PageComponentData | null,
};
export type SignInOrigin = 'form' | 'machine';
export type SignInStepData = {
readonly title: string,
readonly submit: string,
};
export type SolvedAlertData = {
readonly id: string,
readonly title: string,
readonly startedAt: string,
readonly endedAt: string,
};
export type SourceImage = {
readonly key: string,
readonly reference: string,
readonly folder: string,
readonly digest: string,
};
export type SpotlightItemData = {
readonly type: SpotlightType,
readonly place: string,
readonly item: MenuItemData,
readonly words: string[],
readonly takesWords: boolean,
readonly form: CreationFormData | null,
};
export type SpotlightSearchData = {
readonly lines: SearchResultData[],
readonly found: SearchFoundData[],
readonly count: number,
readonly isCountCapped: boolean,
readonly hasMore: boolean,
readonly offers: SearchOfferData[],
};
export type SpotlightType = 'page' | 'setting' | 'action';
export type StartAccountLoginData = {
readonly provider: string,
readonly accountId: string | null,
};
export type StartStep = 'machine' | 'place' | 'folder' | 'project' | 'image' | 'container' | 'driver' | 'prompt' | 'provider';
export type StateTone = 'good' | 'warn' | 'danger' | 'busy' | 'quiet' | 'waiting';
export type StepDialog = {
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type StepProgressData = {
readonly step: number,
readonly count: number,
};
export type StopIdleProcessData = {
readonly idleMinutes: number,
};
export type StopProcessData = {
readonly output: string | null,
};
export type StopReason = 'requested' | 'all-requested' | 'unanswered' | 'idle' | 'run-ended' | 'container-gone' | 'agent-stopped' | 'agent-deleted' | 'driver' | 'cleaned-up' | 'ended-while-away';
export type StoppedService = {
readonly service: string,
readonly outcome: StoppedServiceOutcome,
readonly cause: string,
readonly exitCode: number,
readonly since: number,
};
export type StoppedServiceOutcome = 'down' | 'gave-up' | 'back';
export type StoppedTextData = {
readonly stoppedAt: string,
readonly key: string | null,
readonly writtenAt: string | null,
readonly textId: string | null,
readonly start: number,
readonly writtenLength: number,
readonly pieces: string[],
readonly isSettled: boolean,
};
export type StoppedWork = 'paused' | 'ended';
export type StorageData = {
readonly total: string,
readonly cache: string,
readonly rows: StorageRowData[],
readonly warning: string | null,
};
export type StorageKind = 'agent-copies' | 'clean-copies' | 'chats' | 'images' | 'build-cache' | 'volumes' | 'backups' | 'previous-versions' | 'database';
export type StorageRowData = {
readonly kind: string,
readonly label: string,
readonly size: string,
readonly href: string | null,
readonly clear: PageActionData | null,
};
export type StorageSettingsPage = {
storage: StorageData,
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type StorageShare = {
readonly kind: StorageKind,
readonly bytes: number,
readonly measuredAt: string,
readonly href: string | null,
readonly clearableBytes: number,
readonly isOnServer: boolean,
};
export type StoredChoiceMenuActionData = {
readonly name: string,
readonly choice: string,
type: string,
};
export type StreamJsonEventType = 'assistant' | 'user' | 'system' | 'result' | 'control_response' | 'stream_event' | 'rate_limit_event';
export type SwitchedDomain = {
readonly label: string,
readonly isCore: boolean,
readonly required: string[],
readonly runningWork: string[],
};
export type SystemData = {
readonly version: string,
readonly isUpdating: boolean,
};
export type SystemLogData = {
readonly filters: ListFiltersData,
readonly severityLabel: string,
readonly messageLabel: string,
readonly timesLabel: string,
readonly timeLabel: string,
readonly emptyText: string,
};
export type SystemLogEntryPage = {
systemLogEntry: SystemLogEntryPanelData,
systemLog: SystemLogData,
logEntries: SystemLogItemData[],
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SystemLogEntryPanelData = {
severity: string,
severityTone: StateTone,
readonly entry: SystemLogEntryResource,
readonly severityLabel: string,
readonly sourceLabel: string,
readonly timesLabel: string,
readonly firstLabel: string,
readonly lastLabel: string,
readonly eachTimeLabel: string,
readonly exceptionLabel: string,
readonly fileLabel: string,
readonly dataLabel: string,
readonly traceLabel: string,
};
export type SystemLogEntryResource = {
readonly id: string,
readonly severity: LogSeverity,
readonly message: string,
readonly source: string | null,
readonly data: string | null,
readonly exception: LoggedExceptionData | null,
readonly fingerprint: string,
readonly timesLogged: number,
readonly lastLoggedAt: string,
readonly createdAt: string,
readonly loggedTimes: string[],
};
export type SystemLogFilter = 'all' | 'errors' | 'warnings';
export type SystemLogItemData = {
readonly id: string,
readonly message: string,
readonly severityLabel: string,
readonly severityTone: StateTone,
readonly timesLogged: number,
readonly lastLoggedAt: string,
readonly href: string,
};
export type SystemLogPageLayout = {
systemLog: SystemLogData,
logEntries: SystemLogItemData[],
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type SystemLogSettingsPage = {
systemLog: SystemLogData,
logEntries: SystemLogItemData[],
title: string,
section: SettingGroupData,
sectionGroups: SectionLinkGroupData[],
sectionHeaderComponent: PageComponentData | null,
sectionComponent: PageComponentData | null,
sectionBlockComponent: PageComponentData | null,
sectionFooterComponent: PageComponentData | null,
changedLabel: string,
savingLabel: string,
savedLabel: string,
searchLabel: string,
clearSearchLabel: string,
openSectionLabel: string,
searchSections?: SettingSearchSectionData[],
emptyText: string,
panel: PagePanelData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type TemporaryFolder = {
readonly parent: string,
readonly namePrefix: string | null,
readonly keptSeconds: number,
readonly writtenFile: string | null,
};
export type TerminalMenuItemData = {
readonly key: string,
readonly label: string,
readonly line: string | null,
readonly mark: string | null,
readonly detail: string | null,
readonly onSelect: object | MenuSelectionData,
readonly showsWith: string | null,
};
export type TerminalProcessStartData = {
readonly process: string,
readonly command: string,
readonly key: string,
readonly isExternal: boolean,
readonly keepsPlace: boolean,
};
export type TerminalProcessWorkData = {
readonly starts: TerminalProcessStartData[],
readonly stops: string[],
readonly segments: string[],
};
export type TerminalProgramData = {
readonly key: string,
readonly label: string,
readonly mark: DriverMarkData,
};
export type TerminalWorkType = 'start' | 'stop' | 'segment-stop';
export type TextBlockData = {
readonly html: string | null,
readonly code: CodeBlockData | null,
};
export type TextEdit = 'cut' | 'copy' | 'paste' | 'select-all';
export type TextEditMenuActionData = {
readonly edit: TextEdit,
type: string,
};
export type TextFileData = {
readonly href: string,
readonly name: string,
readonly isImage: boolean,
};
export type TextWordsOfferData = {
readonly component: PageComponentData,
};
export type ToolAnswerData = {
readonly typeLabel: string,
readonly isList: boolean,
readonly fields: ToolFieldData[],
readonly example: ToolExampleData | null,
};
export type ToolAnswersData = {
readonly answers: Record<string, Record<string, any>>,
};
export type ToolCardData = {
readonly runId: string,
readonly frames: ToolFrameData[],
readonly journalToolTypes: Record<string, ToolType>,
readonly showsLines: boolean,
readonly refusalsTitle: string | null,
readonly catchingUp: string | null,
readonly isHeld: boolean,
};
export type ToolCardResource = {
readonly id: string,
readonly actorId: string,
readonly card: ToolCardData,
readonly isStale: boolean,
readonly createdAt: string,
readonly updatedAt: string,
readonly sourceDigest: string | null,
readonly form: string | null,
};
export type ToolChoiceData = {
readonly label: string,
readonly fields: ToolFieldData[],
};
export type ToolConditionData = {
readonly origin: ToolOrigin,
readonly types: ToolType[],
readonly journalTools: string[],
readonly exceptJournalTools: string[],
readonly folders: string[],
readonly isToolSearchLeftOut: boolean,
readonly exceptToolsGiven: Record<string, string>,
readonly givenValues: string[],
readonly inputField: string | null,
readonly inputPrefix: string | null,
readonly inputValues: string[],
readonly driverTools: string[],
readonly pathEndings: string[],
readonly onlyGiven: string[],
readonly inputSuffix: string | null,
};
export type ToolDescriptionData = {
readonly purpose: string,
readonly inputs: Record<string, string>,
};
export type ToolExampleData = {
readonly text: string,
readonly type: ToolExampleType,
};
export type ToolExampleType = 'value' | 'literal' | 'words';
export type ToolFailure = {
readonly toolName: string,
readonly callId: string,
readonly output: string,
};
export type ToolFieldData = {
readonly name: string,
readonly typeLabel: string,
readonly isRequired: boolean,
readonly isList: boolean,
readonly mark: string | null,
readonly description: string | null,
readonly values: string[],
readonly fields: ToolFieldData[],
readonly choices: ToolChoiceData[],
readonly example: ToolExampleData | null,
};
export type ToolFrameData = {
readonly rules: ToolRuleData[],
};
export type ToolOrigin = 'anywhere' | 'journal' | 'driver';
export type ToolRefusalData = {
readonly toolName: string,
readonly reason: string,
readonly callMeta: Record<string, any>,
};
export type ToolRuleData = {
readonly type: ToolRuleType,
readonly condition: ToolConditionData,
readonly text: string | null,
readonly key: string | null,
readonly reach: FolderReachData | null,
readonly lineRefusals: LineRefusalsData | null,
readonly refusedCommands: RefusedCommandData[],
readonly allowedCommands: string[],
readonly shared: SharedRefusalData | null,
readonly isContained: boolean,
};
export type ToolRuleType = 'allow' | 'deny' | 'stop' | 'text' | 'shell_line' | 'stays_in_folder' | 'only_reads' | 'folder_pending' | 'refused_commands' | 'allowed_commands';
export type ToolSnapshotData = {
readonly version: string,
readonly toolVersions: Record<string, string>,
readonly descriptions: Record<string, ToolDescriptionData>,
};
export type ToolType = 'read' | 'web' | 'write' | 'shell' | 'journal' | 'subagent' | 'skill' | 'other';
export type TotalRange = {
readonly leastBytes: number,
readonly mostBytes: number,
readonly comfortableBytes: number | null,
};
export type TriedPackage = {
readonly package: string,
readonly version: string,
readonly domains: string[],
readonly folders: Record<string, string>,
readonly isFromComposer: boolean,
};
export type TriedPage = {
readonly address: string,
readonly isTried: boolean,
readonly fault: string | null,
};
export type TriggerChipData = {
readonly text: string,
readonly isCode: boolean,
};
export type TriggerChoiceData = {
readonly label: string,
readonly values: string[],
readonly within: string | null,
};
export type TriggerConditionData = {
readonly key: string,
};
export type TriggerFacts = {
readonly actorId: string,
};
export type TriggerFormData = {
readonly key: string,
readonly label: string,
readonly group: string,
readonly icon: Icon,
readonly inputs: TriggerInputData[],
};
export type TriggerInputData = {
readonly name: string,
readonly label: string,
readonly type: TriggerInputType,
readonly isList: boolean,
readonly isRequired: boolean,
readonly isCode: boolean,
readonly isDotted: boolean,
readonly hasPlurals: boolean,
readonly isExample: boolean,
readonly choices: TriggerChoiceData[],
readonly about: string,
readonly dependsOn: string | null,
};
export type TriggerInputType = 'words' | 'tokens' | 'text' | 'choice';
export type TriggerPluralData = {
readonly word: string,
readonly forms: string[],
};
export type TriggerTarget = {
readonly chips: TriggerChipData[],
readonly moment: string,
};
export type TurnEnding = 'finished' | 'refused_by_image';
export type TurnUsage = {
readonly limits: UsageLimitData[],
readonly tokens: number | null,
};
export type TypeShape = 'named' | 'union' | 'intersection';
export type UnavailableConditionData = {
readonly saved: Record<string, any>,
readonly key: string,
};
export type UnresolvedReason = 'unknown_program' | 'unknown_subcommand' | 'unknown_option' | 'unknown_wrapper_option' | 'interpreted_source' | 'dynamic_argument' | 'unresolved_executable' | 'unsupported_syntax' | 'uncertain_option';
export type UpdateAccountData = {
readonly label?: string,
readonly deliveryMethod?: DeliveryMethod,
};
export type UpdateAgentPublicationData = {
readonly requestNumber: number,
readonly deliveryFailure: string,
};
export type UpdateBarData = {
readonly status: UpdateBarStatus,
readonly headline: string,
readonly detail: string | null,
readonly steps: string[],
readonly stepNumber: number,
readonly stepLabel: string | null,
readonly startedAt: string | null,
readonly logAction: PageActionData | null,
readonly action: PageActionData | null,
readonly reloadLabel: string,
readonly closeLabel: string,
};
export type UpdateBarStatus = 'working' | 'done' | 'failed';
export type UpdateDomainSwitchData = {
readonly isOn: boolean,
};
export type UpdateLogData = {
readonly lines: string[],
readonly before: number,
};
export type UpdateProcessData = {
readonly type: ProcessType,
};
export type UpdateResult = 'updated' | 'failed' | 'running';
export type UpdateStatus = {
readonly installed: string | null,
readonly newest: string | null,
readonly isRunning: boolean,
readonly result: UpdateResult | null,
readonly step: UpdateStep | null,
readonly started: string | null,
readonly finished: string | null,
readonly target: string | null,
readonly heartbeat: string | null,
readonly requested: string | null,
readonly extension: ExtensionRun | null,
readonly stepped: string | null,
readonly waitsForAgents: boolean,
readonly updated: string | null,
readonly reason: string | null,
};
export type UpdateStep = 'build' | 'install' | 'restart';
export type UsageData = {
readonly label: string,
readonly percent: number,
readonly resetsAt?: string,
};
export type UsageLimitData = {
readonly windowMinutes: number,
readonly usedPercent: number,
readonly resetsAt: string,
readonly reportedAt: string,
readonly model: string | null,
};
export type UsageReceipt = {
readonly key: string,
readonly measuredAt: string,
};
export type UsageReporting = {
readonly withoutLimits: string | null,
readonly withoutTokens: string | null,
};
export type UsedMemoryData = {
readonly bytes: number,
readonly isIncomplete: boolean,
};
export type UserAddedDialog = {
user: UserItemData,
dialogTitle: string,
step: PageComponentData,
shownStep: StepProgressData | null,
closeValues: Record<string, string>,
};
export type UserItemData = {
readonly id: string,
readonly name: string,
readonly email: string,
readonly firstName: string,
readonly role: string,
readonly isYou: boolean,
readonly joinedOn: string | null,
readonly belongings: string | null,
readonly joinHref: string | null,
readonly changeRole: PageActionData | null,
readonly delete: PageActionData | null,
};
export type UsersData = {
readonly users: UserItemData[],
readonly addDialog: DialogReferenceData,
};
export type UsersPage = {
users: UsersData,
title: string,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type VersionData = {
readonly fields: ReaderFieldData[],
readonly updateAction: PageActionData,
readonly logAction: PageActionData | null,
};
export type VersionStatus = 'up_to_date' | 'newer_ready' | 'updating' | 'failed';
export type ViewerData = {
readonly type: ViewerType,
readonly id: string,
readonly name: string,
readonly canShare: boolean,
};
export type ViewerType = 'owner' | 'member';
export type VolumeDriverData = {
readonly Options: Record<string, string>,
};
export type VolumeInspection = {
readonly name: string,
readonly createdAt: string,
readonly labels: Record<string, string>,
};
export type VolumeInspectionData = {
readonly name: string,
readonly createdAt: string,
readonly labels: Record<string, string>,
};
export type VolumeLabel = 'journal.installation' | 'journal.storage' | 'journal.generation' | 'journal.purpose';
export type VolumeOptionData = {
readonly Subpath: string,
readonly NoCopy: boolean,
readonly DriverConfig?: VolumeDriverData,
};
export type VolumePurpose = 'scratch' | 'temporary' | 'disk-probe';
export type VolumeRemoval = {
readonly volume: VolumeInspectionData,
};
export type VolumeReservation = {
readonly installationId: string,
readonly volumeId: string,
readonly generationId: string,
readonly purpose: string,
};
export type WaitingRecord = {
readonly record: undefined,
readonly title: string,
readonly icon: Icon | `${string}:${string}`,
readonly address: string,
readonly since: string,
readonly place: undefined | null,
readonly askerActorId: string | null,
};
export type WaitingSelection = {
readonly viewer: WaitingViewer,
readonly most: number,
readonly askerActorIds: string[] | null,
};
export type WaitingTextsData = {
readonly reported: Record<string, string>,
readonly staying: string[],
readonly stayingSince: string | null,
readonly waiting: string[],
readonly waitingSince: string | null,
readonly workedAt: string | null,
readonly workedBeforeReply: string | null,
readonly repliedAt: string | null,
readonly stoppedAt: string | null,
};
export type WaitingViewer = {
readonly actor: undefined,
readonly actorIds: string[],
};
export type WayData = {
readonly icon: Icon,
readonly title: string,
readonly line: string,
readonly action: PageActionData,
};
export type WebPage = {
readonly title: string,
readonly url: string,
};
export type WelcomeSetupPage = {
nextHref: string,
header: SetupHeaderData,
layout: SetupStepLayoutData,
breadcrumbs: BreadcrumbData[],
hasTopBar: boolean,
};
export type WireType = 0 | 1 | 2 | 5;
export type WordsMenuActionData = {
readonly field: string,
readonly page: PageActionData,
type: string,
};
export type WorkScopeResource = {
readonly id: string,
readonly actorId: string,
readonly subject: string,
readonly closedAt: string | null,
readonly createdAt: string,
readonly updatedAt: string,
};
export type WorkerLine = 'images' | 'copies' | 'checks' | 'signins' | 'long' | 'files' | 'demos';
export type WorkingFolder = {
readonly path: string,
readonly mounts: Mount[],
readonly hasDriverTools: boolean,
readonly key: string | null,
readonly sharedFiles: SharedFiles | null,
};
export type WrapQuestionData = {
readonly command: string,
readonly fillsSecrets: boolean,
readonly marksLine: boolean,
};
export type WrappedLine = {
readonly source: string,
readonly segments: WrappedSegmentData[],
};
export type WrappedSegmentData = {
readonly id: string,
readonly text: string,
};
export const beforeCommandConditionLimits = {
    "program": 80,
    "arguments": 16,
    "option": 80,
    "value": 80,
    "key": 80
}
export const beforeFileWriteConditionLimits = {
    "endings": 16,
    "key": 80
}
export const beforeJournalToolConditionLimits = {
    "key": 80
}
export const beforeMcpToolConditionLimits = {
    "server": 80,
    "tool": 120,
    "key": 80
}
export const confirmLimits = {
    "answer": 240
}
export const createBackgroundProcessLimits = {
    "name": 120,
    "command": 4000,
    "machine": 120
}
export const createJournalProcessLimits = {
    "journalWork": 80,
    "name": 120,
    "command": 4000
}
export const learnShellClassificationLimits = {
    "segment": 4000
}
export const messageShownConditionLimits = {
    "key": 80
}
export const messageWordConditionLimits = {
    "words": 64,
    "key": 80
}
export const occurrenceConditionLimits = {
    "key": 80
}
export const recordFileChangesLimits = {
    "call": 128,
    "id": 64
}
export const recordServedRequestLimits = {
    "method": 8,
    "path": 512,
    "status": 599
}
export const recordSetupProgressLimits = {
    "stage": 20
}
export const recordSystemLogEntryLimits = {
    "message": 2000
}
export const recordUsageLimitsLimits = {
    "subscription": 64
}
export const runTextPieceLimits = {
    "words": 100000
}
export const triggerConditionLimits = {
    "key": 80
}
export const unavailableConditionLimits = {
    "key": 80
}
export const updateAccountLimits = {
    "label": 120
}
export const usageLimitLimits = {
    "usedPercent": 100
}
