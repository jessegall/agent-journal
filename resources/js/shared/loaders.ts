// The shared library a domain's components import as @shared/loaders: one loader call by a same-page partial reload,
// and the descriptors of Core's own loaders; a domain declares its loaders beside its own code.
import type { Loader } from "@/framework/loaders";
import type { NotificationChangePage, NotificationChangesInput, NotificationPage, NotificationPageInput } from "@generated/types/shell";
import type { AgentToolCallDetailData, AgentToolCallInput, AgentToolCallsData, AgentToolCallsInput } from "@generated/types/web";

export { load, LoaderCancelled, LoaderFailed } from "@/framework/loaders";
export type { Loader, LoaderReply as LoaderAnswer } from "@/framework/loaders";

export const shellNotifications: Loader<NotificationPageInput, NotificationPage> = { replyKey: "notificationPage" };
export const shellNotificationChanges: Loader<NotificationChangesInput, NotificationChangePage> = { replyKey: "notificationChanges" };
export const webAgentToolCalls: Loader<AgentToolCallsInput, AgentToolCallsData> = { replyKey: "agentToolCalls" };
export const webAgentToolCall: Loader<AgentToolCallInput, AgentToolCallDetailData> = { replyKey: "agentToolCall" };
