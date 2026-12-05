export type GatewayConfigureSectionData = {
readonly gatewayKeys: string[],
};
export type GatewayEndpointStatus = 'opening' | 'open' | 'closing' | 'closed';
export type GatewayOperationType = 'open' | 'close';
export type GatewayOutcome = 'succeeded' | 'failed';
export type GatewayRevisionData = {
readonly id: string,
readonly gatewayKey: string,
readonly version: number,
readonly executableVersion: string,
readonly providerHost: string,
readonly publicOrigin: string,
readonly listenerPort: number,
readonly secretReferences: string[],
readonly isDefault: boolean,
readonly isDisabled: boolean,
readonly setupProblems: string[],
readonly isHealthy: boolean | null,
readonly dependentShares: RootShareData[],
};
export type RootShareData = {
readonly id: string,
readonly number: number,
readonly status: ShareStatus,
};
export type SavedSharePreviewData = {
readonly id: string,
readonly digest: string,
readonly selectedIds: string[],
readonly expiresAt: string,
};
export type ShareAuditActor = 'owner' | 'agent' | 'system' | 'visitor';
export type ShareAuditData = {
readonly entries: ShareAuditEntryData[],
readonly nextAfter: string | null,
readonly prunedAllowedReads: number,
readonly prunedRefusedReads: number,
readonly prunedLifecycleRecords: number,
readonly lastPrunedAt: string | null,
};
export type ShareAuditEntryData = {
isRead: boolean,
readonly id: string,
readonly type: ShareAuditType,
readonly occurredAt: string,
readonly reasonCode: string | null,
readonly actor: ShareAuditActor,
};
export type ShareAuditType = 'created' | 'approved' | 'scope_refreshed' | 'activated' | 'activation_failed' | 'retried' | 'revoked' | 'expired' | 'read_allowed' | 'read_denied' | 'gateway_changed' | 'audit_pruned';
export type ShareCandidateData = {
readonly type: string,
readonly id: string,
readonly title: string,
readonly publicationVersion: string,
readonly isShared: boolean,
};
export type ShareControlsSectionData = {
readonly id: string,
readonly status: ShareStatus,
readonly canReveal: boolean,
readonly canRetry: boolean,
readonly canRevoke: boolean,
};
export type ShareFiltersData = {
readonly rootType: string | null,
readonly gateway: string | null,
readonly expiresBefore: string | null,
readonly after: string | null,
readonly status?: ShareStatus,
};
export type ShareLinkData = {
readonly url: string,
};
export type ShareListItemData = {
readonly id: string,
readonly number: number,
readonly status: ShareStatus,
readonly rootType: string,
readonly rootId: string,
readonly gatewayKey: string | null,
readonly expiresAt: string,
readonly isProposal: boolean,
};
export type ShareMemberData = {
readonly targetType: string,
readonly targetId: string,
readonly linkId: string,
};
export type SharePreviewData = {
readonly rootReference: string,
readonly rootTitle: string,
readonly candidates: ShareCandidateData[],
readonly openProposals: RootShareData[],
readonly savedPreview?: SavedSharePreviewData,
readonly liveShare?: RootShareData,
};
export type ShareProposalStatusData = {
readonly number: number,
readonly status: ShareStatus,
};
export type ShareRelationType = 'owned' | 'linked';
export type ShareRuntimeData = {
readonly isOffline: boolean,
readonly endpointVersion: number | null,
readonly lastHealthAt: string | null,
readonly isHealthy: boolean,
};
export type ShareStatus = 'proposed' | 'pending' | 'active' | 'failed' | 'revoked' | 'expired';
