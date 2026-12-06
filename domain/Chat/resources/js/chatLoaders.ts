import type { Loader } from "@shared/loaders";
import type { AgentInput, AgentPageData, AgentProjectsData, ChatItemsPageData, FoldedChatsInput, SubagentsData } from "@generated/types/chat";

/** The Chat domain's loaders, each named by the key its reply comes back under. */
export const chatFoldedChats: Loader<FoldedChatsInput, AgentPageData> = { replyKey: "foldedChats" };
export const chatSubagents: Loader<AgentInput, SubagentsData> = { replyKey: "agentBranches" };
export const chatSubagentChat: Loader<AgentInput, ChatItemsPageData> = { replyKey: "branchChat" };
export const chatAgentProjects: Loader<AgentInput, AgentProjectsData> = { replyKey: "agentProjects" };
