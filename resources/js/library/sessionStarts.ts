// The shared library a domain's components import as @library/sessionStarts: Core's routes for an agent's session, to create
// a chat's agent, start, switch, interrupt, stop or cancel it and read its accounts, and Home, where New chat opens.
export { startMain, switchMethod, switchStage } from '@/routes/profiles';
export { assign as assignAgentProject, unassign as unassignAgentProject } from '@/routes/agents/project';
export { recheck, retry } from '@/routes/agents/switch';
export { approve as approveDispatch, refuse as refuseDispatch } from '@/routes/agents/dispatch';
export {
    cancelStart,
    checkStart,
    createMain as createMainAgent,
    effort as changeAgentEffort,
    model as changeAgentModel,
    interrupt as interruptTurn,
    stop as stopSession,
} from '@/routes/agents';
export { dismiss as dismissStartOutcome } from '@/routes/agents/start-outcome';
export { terminal as terminalPage } from '@/routes/web';
export { accounts as accountsPage } from '@/routes/accounts';
export { home as homePage } from '@/routes';
export type { EligibleAccountData, EligibleAccountsData } from '@/generated/types/accounts';
