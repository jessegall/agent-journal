import type { ProblemSection, ProblemSeverity } from "@/types/generated";

/**
 * What the console asks of the server, in the browser's words: the Open list's filter and page, the expanded
 * group, the picker's search and page, and the agent or new agent the owner picked.
 */
export type ProblemView = { severity?: ProblemSeverity; cursor?: string };

export type ProblemHistory = {
    section: Exclude<ProblemSection, "open">;
    cursor?: string;
    older?: boolean;
};

export type ProblemPicker = {
    query?: string;
    cursor?: string;
    chooseStart?: boolean;
};

export type ProblemHelpChoice =
    | { actorId: string; expectedSessionId: string | null }
    | {
          driver: string;
          model: string;
          accountId?: string;
          accountRevision?: number;
      };
