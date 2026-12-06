import type { Loader } from "@shared/loaders";
import type { AgentTasksInput, TaskListView } from "@generated/types/tasks";

/** The Tasks domain's loaders, each named by the key its reply comes back under. */
export const tasksAgentTasks: Loader<AgentTasksInput, TaskListView> = { replyKey: "agentTasks" };
