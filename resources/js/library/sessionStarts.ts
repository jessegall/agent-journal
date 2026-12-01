// What a page needs to start and stop agents: the routes it posts to and the pages it links to.
export {
    stop as stopAgent,
    model as changeAgentModel,
    effort as changeAgentEffort,
    switchMethod as switchAgent,
} from "@/routes/agents";
export { startAgent } from "@/routes/chat";
export { accounts as accountsPage } from "@/routes/accounts";
export { home as homePage } from "@/routes";
export type { EligibleAccountData, EligibleAccountsData } from "@/generated/types/accounts";
