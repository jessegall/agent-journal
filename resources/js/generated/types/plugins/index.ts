export type CheckPanelData = {
readonly type: PluginPanelType,
readonly title: string,
readonly rows: CheckPanelRowData[],
readonly emptyText: string,
};
export type CheckPanelRowData = {
readonly label: string,
readonly detail: string,
};
export type CheckRunState = 'queued' | 'running' | 'passed' | 'findings' | 'incomplete' | 'failed' | 'cancelled';
export type CheckRuns = 'manual' | 'after_edits';
export type CheckTrigger = 'manual' | 'edits';
export type CheckoutScope = 'own' | 'shared';
export type ListChangeData = {
readonly added: string[],
readonly removed: string[],
};
export type PluginCheckRunResource = {
readonly id: string,
readonly pluginId: string,
readonly releaseId: string,
readonly projectId: string,
readonly checkoutId: string,
readonly actorId: string,
readonly grantRevision: number,
readonly state: CheckRunState,
readonly claim: string | null,
readonly claimedUntil: undefined | null,
readonly snapshotFolder: string | null,
readonly snapshotDigest: string | null,
readonly head: string | null,
readonly findings: Record<string | number, any> | null,
readonly coverage: Record<string | number, any> | null,
readonly reason: string | null,
readonly endedAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly checkKey: string,
readonly trigger: CheckTrigger,
readonly checkoutScope: CheckoutScope,
readonly root: PluginResource | null,
};
export type PluginListEntryData = {
readonly key: string,
readonly version: string,
readonly repository: string,
readonly revision: string,
readonly commit: string,
};
export type PluginListFilter = 'all' | 'installed';
export type PluginPanelType = 'findings' | 'coverage';
export type PluginReleasePreviewData = {
readonly plugin: string,
readonly release: string,
readonly key: string,
readonly version: string,
readonly source: ReleaseSourceData,
readonly digest: string,
readonly files: string[],
readonly permissions: string[],
readonly status: PluginReleaseStatus,
};
export type PluginReleaseResource = {
readonly id: string,
readonly pluginId: string,
readonly version: string,
readonly commit: string | null,
readonly manifestVersion: number,
readonly protocolVersion: number,
readonly digest: string,
readonly manifest: Record<string | number, any>,
readonly capabilities: Record<string | number, any>,
readonly approvedAt: undefined | null,
readonly revokedAt: undefined | null,
readonly createdAt: string,
readonly updatedAt: string,
readonly sourceType: PluginSourceType,
readonly sourceLocation: string,
readonly sourceRevision: string | null,
readonly root: PluginResource | null,
};
export type PluginReleaseStatus = 'staged' | 'approved' | 'revoked';
export type PluginResource = {
readonly id: string,
readonly actorId: string,
readonly key: string,
readonly source: string,
readonly status: PluginStatus,
readonly createdAt: string,
readonly updatedAt: string,
};
export type PluginSettingType = 'flag' | 'text' | 'number' | 'choice' | 'paths';
export type PluginSourceType = 'shipped' | 'folder' | 'git';
export type PluginStatus = 'installed' | 'removed';
export type ProjectPluginAccessData = {
readonly managersMayUpdate: boolean,
readonly seenRevision: number,
};
export type ProjectPluginResource = {
readonly id: string,
readonly pluginId: string,
readonly releaseId: string,
readonly projectId: string,
readonly checkoutId: string,
readonly state: ProjectPluginState,
readonly grantRevision: number,
readonly settings: Record<string | number, any>,
readonly createdAt: string,
readonly updatedAt: string,
readonly permissions: Record<string | number, any>,
readonly managersMayUpdate: boolean,
readonly previousReleaseId: string | null,
readonly previousSettings: Record<string | number, any>,
readonly previousPermissions: Record<string | number, any>,
readonly eligiblePaths: Record<string | number, any>,
readonly checkRuns: CheckRuns,
readonly root: PluginResource | null,
};
export type ProjectPluginState = 'off' | 'on';
export type ReleaseComparisonData = {
readonly from: ReleaseVersionData,
readonly to: ReleaseVersionData,
readonly skills: ListChangeData,
readonly permissions: ListChangeData,
readonly checks: ListChangeData,
readonly paths: ListChangeData,
readonly settings: ListChangeData,
readonly misfitSettings: string[],
readonly isCompatible: boolean,
};
export type ReleaseSourceData = {
readonly type: PluginSourceType,
readonly location: string,
readonly revision: string | null,
readonly commit: string | null,
};
export type ReleaseVersionData = {
readonly version: string,
readonly digest: string,
};
export type RestoreProjectPluginData = {
readonly seenRevision: number,
};
export type ScheduleAdvisoryCheckData = {
readonly runId: string,
readonly projectId: string,
readonly checkoutId: string,
readonly checkKey: string,
readonly grantRevision: number,
readonly checkoutScope: CheckoutScope,
};
export type SnapshotResult = 'captured' | 'changing' | 'unsupported-source' | 'unavailable';
export type StagePluginReleaseData = {
readonly source: PluginSourceType,
readonly location: string,
readonly revision: string | null,
readonly commit: string | null,
};
export type UpdateProjectPluginData = {
readonly reviewedDigest: string,
readonly seenRevision: number,
};
export type UpdateProjectPluginSettingsData = {
readonly settings: Record<string, any>,
readonly eligiblePaths: string[],
readonly checkRuns: CheckRuns,
readonly seenRevision: number,
};
