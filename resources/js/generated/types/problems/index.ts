export type ProblemAction = 'ignore' | 'show' | 'show-all';
export type ProblemBulkAction = 'show-all';
export type ProblemChangeResource = {
readonly id: string,
readonly sequence: number,
readonly problemId: string | null,
readonly transition: ProblemTransitionType,
readonly label: string | null,
readonly createdAt: string | null,
};
export type ProblemConsoleData = {
readonly readKey: string,
readonly section: ProblemSection,
readonly severity: ProblemSeverity | null,
readonly items: ProblemListItemData[],
readonly previous: string | null,
readonly next: string | null,
};
export type ProblemHelpData = {
readonly readKey: string,
readonly recipients: ProblemRecipientData[],
readonly next: string | null,
readonly previous: string | null,
};
export type ProblemIgnoreResource = {
readonly id: string,
readonly problemId: string,
readonly actorType: string,
readonly actorId: string,
readonly fingerprint: string,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProblemItemActionType = 'ignore' | 'show';
export type ProblemListItemData = {
readonly id: string,
readonly version: number,
readonly severity: ProblemSeverity,
readonly status: ProblemStatus,
readonly source: string,
readonly since: string,
readonly title: string,
readonly reason: string,
readonly advice: string,
readonly command: string | null,
readonly closedAt: string | null,
readonly closedReason: string | null,
readonly recipient: string | null,
readonly conversationUrl: string | null,
readonly hasHelp: boolean,
readonly isRecipientRead: boolean,
readonly repairResult: string | null,
};
export type ProblemReason = 'call-refused' | 'call-unreachable' | 'contained-quiet' | 'release-mismatch' | 'missing' | 'stopped' | 'unhealthy' | 'failed-step';
export type ProblemRecipientData = {
readonly id: string,
readonly label: string,
readonly state: string,
readonly expectedSessionId: string | null,
};
export type ProblemResource = {
readonly id: string,
readonly activeKey: string | null,
readonly fingerprint: string,
readonly since: string,
readonly version: number,
readonly status: ProblemStatus,
readonly closedAt: string | null,
readonly closedReason: string | null,
readonly recipientType: string | null,
readonly recipientId: string | null,
readonly inboxId: string | null,
readonly messageId: string | null,
readonly handoffVersion: number | null,
readonly createdAt: string | null,
readonly updatedAt: string | null,
};
export type ProblemSection = 'open' | 'cleared' | 'fixed' | 'ignored';
export type ProblemSeverity = 'error' | 'warning';
export type ProblemStatus = 'open' | 'fixed' | 'cleared';
export type ProblemSummaryData = {
readonly errors: number,
readonly warnings: number,
readonly cleared: number,
readonly fixed: number,
readonly ignored: number,
readonly transitionSequence: number,
readonly revision: string,
readonly ownerId: string,
};
export type ProblemTransitionData = {
readonly sequence: number,
readonly problemId: string | null,
readonly type: ProblemTransitionType,
readonly label: string | null,
};
export type ProblemTransitionType = 'new' | 'changed' | 'fixed' | 'cleared' | 'handed-off' | 'preferences';
export type ProblemTransitionsData = {
readonly readKey: string,
readonly entries: ProblemTransitionData[],
readonly nextSequence: number,
readonly hasMore: boolean,
readonly hasRetentionGap: boolean,
};
export type ProblemType = 'installation-service';
