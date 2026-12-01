// The shared library a domain's components import as @library/sessionStarts: Core's routes for an agent's session, to create
// a chat's agent, start, switch, interrupt, stop or cancel it and read its accounts, Home, where New chat opens, and the
// Projects page, where a project is added.
export { startMain, switchMethod, switchStage } from "@/routes/profiles";
export { access as setProjectAccess } from "@/routes/agents/project";
export { recheck, retry } from "@/routes/agents/switch";
export { approve as approveDispatch, refuse as refuseDispatch } from "@/routes/agents/dispatch";
export {
    cancelStart,
    checkStart,
    startNew as startNewAgent,
    effort as changeAgentEffort,
    model as changeAgentModel,
    interrupt as interruptTurn,
    stop as stopSession,
} from "@/routes/agents";
export { dismiss as dismissStartOutcome } from "@/routes/agents/start-outcome";
export { terminal as terminalPage } from "@/routes/web";
export { accounts as accountsPage } from "@/routes/accounts";
export { projects as projectsPage } from "@/routes/connections";
export { home as homePage } from "@/routes";
export type { EligibleAccountData, EligibleAccountsData } from "@/generated/types/accounts";
