import type { ProblemSection, ProblemSeverity } from "@generated/types/problems";

/**
 * What the console asks of the server, in the browser's words: the Open list's filter, the expanded group, the
 * picker's search and page, and the agent or new agent the owner picked.
 */
export type ProblemView = { severity?: ProblemSeverity };

export type ProblemHistory = {
    section: Exclude<ProblemSection, "open">;
    older?: boolean;
};

export type ProblemPicker = {
    query?: string;
    cursor?: string;
};

export type ProblemHelpChoice = { actorId: string; expectedSessionId: string | null };
