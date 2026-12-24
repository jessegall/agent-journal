import type { ChatAuthorData } from "@generated/types/chat";

/** One who writes or reads in a talk between agents, as a head names them: their name with their own mark before it. */
export type TalkMemberProps = {
    name: string;
    /** Whose mark stands before the name; none for a subagent, which has a mark of its own. */
    author?: ChatAuthorData;
    isSubagent?: boolean;
};
