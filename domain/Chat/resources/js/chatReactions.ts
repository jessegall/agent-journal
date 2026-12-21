import type { ChatReactionData } from "@generated/types/chat";

/**
 * Whether the viewer gave the reaction.
 */
export function isReactionGiven(reactions: readonly ChatReactionData[], reaction: string): boolean {
    return reactions.some((given) => given.reaction === reaction && given.isViewers);
}

/**
 * The reactions once the viewer pressed one: added to those of others, or taken back when it was the viewer's own.
 */
export function pressReaction(reactions: readonly ChatReactionData[], reaction: string): ChatReactionData[] {
    const isGiven = isReactionGiven(reactions, reaction);
    const change = isGiven ? -1 : 1;

    if (!reactions.some((given) => given.reaction === reaction)) {
        return [...reactions, { reaction, count: 1, isViewers: true }];
    }

    return reactions
        .map((given) =>
            given.reaction === reaction ? { ...given, count: given.count + change, isViewers: !isGiven } : given,
        )
        .filter((given) => given.count > 0);
}
