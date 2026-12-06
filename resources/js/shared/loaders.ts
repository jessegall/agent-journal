import type { Loader } from "@/framework/loaders";
import type { AgentInput, AgentPageData, AgentProjectsData, ChatItemsPageData, FoldedChatsInput, SubagentsData } from "@generated/types/chat";
import type { NotificationChangePage, NotificationChangesInput, NotificationPage, NotificationPageInput } from "@generated/types/shell";
import type { AgentTasksInput, TaskListView } from "@generated/types/tasks";
import type { AgentToolCallDetailData, AgentToolCallInput, AgentToolCallsData, AgentToolCallsInput } from "@generated/types/web";

export { load, LoaderCancelled, LoaderFailed } from "@/framework/loaders";
export type { LoaderReply as LoaderAnswer } from "@/framework/loaders";

export const chatFoldedChats: Loader<FoldedChatsInput, AgentPageData> = { replyKey: "foldedChats" };
export const chatSubagents: Loader<AgentInput, SubagentsData> = { replyKey: "agentBranches" };
export const chatSubagentChat: Loader<AgentInput, ChatItemsPageData> = { replyKey: "branchChat" };
export const chatAgentProjects: Loader<AgentInput, AgentProjectsData> = { replyKey: "agentProjects" };
export const tasksAgentTasks: Loader<AgentTasksInput, TaskListView> = { replyKey: "agentTasks" };
export const shellNotifications: Loader<NotificationPageInput, NotificationPage> = { replyKey: "notificationPage" };
export const shellNotificationChanges: Loader<NotificationChangesInput, NotificationChangePage> = { replyKey: "notificationChanges" };
export const webAgentToolCalls: Loader<AgentToolCallsInput, AgentToolCallsData> = { replyKey: "agentToolCalls" };
export const webAgentToolCall: Loader<AgentToolCallInput, AgentToolCallDetailData> = { replyKey: "agentToolCall" };
