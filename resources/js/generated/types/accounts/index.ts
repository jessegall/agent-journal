import { StartUnavailableReason } from '../core';
export type AccountListData = {
readonly records: AccountSummaryData[],
readonly attempts: SignInAttemptData[],
readonly methods: DriverMethodsData[],
};
export type AccountMonthCostData = {
readonly usd: string,
readonly observations: number,
readonly monthStart: string,
readonly lastObservedAt: string,
};
export type AccountNoticeData = {
readonly id: string,
readonly driver: string,
readonly reason: AccountNoticeReason,
readonly times: number,
readonly since: string,
};
export type AccountNoticeReason = 'no_account' | 'needs_sign_in' | 'maintenance' | 'account_limited';
export type AccountNoticesData = {
readonly notices: AccountNoticeData[],
};
export type AccountStartData = {
readonly sessionId: string,
readonly startedAt: string,
readonly isRunning: boolean,
};
export type AccountStatus = 'authenticated' | 'unauthenticated' | 'removing' | 'removed';
export type AccountSummaryData = {
readonly id: string,
readonly driver: string,
readonly label: string,
readonly nameRevision: number,
readonly signIn: SignInMethodData,
readonly status: AccountStatus,
readonly identity: string | null,
readonly workspace: string | null,
readonly isActive: boolean,
readonly isStartDefault: boolean,
readonly startModel: string | null,
readonly startEffort: string | null,
readonly runningCount: number,
readonly checkedAt: string | null,
readonly expiresAt: string | null,
readonly recentStarts: AccountStartData[],
readonly usage?: AccountUsageData,
};
export type AccountThreadTokensData = {
readonly total: number,
readonly input: number | null,
readonly cachedInput: number | null,
readonly output: number | null,
readonly reasoningOutput: number | null,
readonly lastTurnTotal: number | null,
readonly observedAt: string,
};
export type AccountUsageData = {
readonly windows: AccountUsageWindowData[],
readonly monthCost?: AccountMonthCostData,
readonly latestThread?: AccountThreadTokensData,
};
export type AccountUsageWindowData = {
readonly limitId: string,
readonly slot: UsageWindowSlot,
readonly usedPercent: number | null,
readonly windowMinutes: number | null,
readonly resetsAt: string | null,
readonly observedAt: string,
};
export type AuthorizationType = 'allows_everything' | 'policies';
export type CommandFolder = 'workspace';
export type DriverMethodsData = {
readonly driver: string,
readonly methods: SignInMethodData[],
};
export type EligibleAccountData = {
readonly id: string,
readonly label: string,
readonly unavailableReason: StartUnavailableReason | null,
readonly unavailableSentence: string | null,
readonly expiresAt: string | null,
readonly signInRevision: number,
readonly isDefault: boolean,
readonly isStartDefault: boolean,
readonly startModel: string,
readonly startEffort: string,
};
export type EligibleAccountsData = {
readonly driver: string,
readonly accounts: EligibleAccountData[],
readonly defaultModel: string | null,
readonly preferredDriver: string | null,
};
export type PolicyOriginType = 'global_default' | 'project_type' | 'profile';
export type ProfileChangeType = 'added' | 'changed' | 'unchanged';
export type ScriptDiagnostic = {
readonly code: string,
readonly message: string,
readonly line: number,
readonly column: number,
readonly length: number,
readonly expectedForm: string,
};
export type SignInAttemptData = {
readonly id: string,
readonly driver: string,
readonly method: SignInMethod,
readonly type: SignInType,
readonly accountId: string | null,
readonly resultAccountId: string | null,
readonly status: SignInStatus,
readonly isAwaitingSignIn: boolean,
readonly expiresAt: string,
readonly refusal: string | null,
};
export type SignInMethod = 'oauth' | 'provider_token' | 'api_key' | 'terminal';
export type SignInMethodData = {
readonly method: SignInMethod,
readonly isSecret: boolean,
readonly billingNote: string,
readonly title: string,
readonly description: string,
readonly billingLabel: string,
readonly secretSource: string | null,
};
export type SignInReceiptData = {
readonly status: SignInReceiptStatus,
readonly attemptId: string | null,
readonly type: SignInType | null,
readonly resultAccountId: string | null,
readonly method: SignInMethod | null,
readonly signInStatus: SignInStatus | null,
readonly refusal: string | null,
};
export type SignInReceiptInput = {
readonly key: string,
readonly driver?: string,
readonly account?: string,
};
export type SignInReceiptStatus = 'started' | 'refused' | 'pending' | 'expired' | 'unknown';
export type SignInStatus = 'starting' | 'waiting' | 'checking' | 'complete' | 'failed' | 'cancelled' | 'expired' | 'interrupted' | 'different_account' | 'already_added' | 'unverified';
export type SignInType = 'new_account' | 'sign_in_again';
export type UsageWindowSlot = 'five_hour' | 'seven_day' | 'primary' | 'secondary';
