import type { ChatAuthorData } from "@generated/types/chat";

/** One who writes or reads in a talk between agents, as a head names them: their name with their own mark before it. */
export type TalkMemberProps = {
    name: string;
    /** Whose mark stands before the name; none for a child, which has a mark of its own. */
    author?: ChatAuthorData;
    /** Whose marks stand before a name that stands for several, such as 10 agents. */
    authors?: ChatAuthorData[];
    isChild?: boolean;
};
