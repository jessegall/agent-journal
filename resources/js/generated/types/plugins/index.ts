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
readonly root: PluginResource | null,
};
export type PluginResource = {
readonly id: string,
readonly actorId: string,
readonly key: string,
readonly source: string,
readonly status: PluginStatus,
readonly createdAt: string,
readonly updatedAt: string,
};
export type PluginStatus = 'installed' | 'removed';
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
readonly root: PluginResource | null,
};
export type ProjectPluginState = 'off' | 'on';
