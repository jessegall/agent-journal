import type { ChatEntryData } from "@generated/types/chat";

/** The entries of one turn: what follows each other of one sort shows together. */
export type EntryGroup = { entry: ChatEntryData; marks: ChatEntryData[] };

/**
 * The turn the entry joins; undefined when it starts a turn of its own. Between two texts there is one box for the
 * messages with each subagent, one place for the subagents started, one for the cards that stand in the chat and one
 * fold of steps. A start and such a card are never folded: the steps after them are a fold of their own.
 */
export function turnToJoin<Turn extends EntryGroup>(turns: readonly Turn[], entry: ChatEntryData): Turn | undefined {
    const last = turns.at(-1);

    if (last === undefined) return undefined;
    if (entry.type === "subagent-message") return subagentTurnToJoin(turns, entry);
    if (standsInChat(entry)) return findBack(turns, (turn) => standsInChat(turn.entry), isStepTurn);
    if (isStep(entry) && entry.groupLine === null) return findBack(turns, isStepTurn, isPassedBySteps);

    return isGroupedWith(last.entry, entry) ? last : undefined;
}

export function isStep(entry: ChatEntryData): boolean {
    return entry.type === "mark" && !entry.search && !entry.isBoundary && !entry.isInline;
}

/** Whether the entry is a card that stands in the chat itself, as one bar. */
export function standsInChat(entry: ChatEntryData): boolean {
    return entry.card?.standsInChat === true;
}

function subagentTurnToJoin<Turn extends EntryGroup>(turns: readonly Turn[], entry: ChatEntryData): Turn | undefined {
    const { type, agentId } = entry.subagentMessage!;

    if (type === "job") return findBack(turns, (turn) => typeOf(turn) === "job", isStepTurn);
    if (type === "report") return findBack(turns, (turn) => typeOf(turn) === "report", never);
    return findBack(
        turns,
        (turn) => typeOf(turn) === "message" && agentOf(turn) === agentId,
        (turn) => isPassedBySteps(turn) || isStepTurn(turn) || (typeOf(turn) !== undefined && !isAbout(turn, agentId)),
    );
}

/** The newest turn that is looked for, back to the first one that may not stand between. */
function findBack<Turn extends EntryGroup>(
    turns: readonly Turn[],
    isFound: (turn: EntryGroup) => boolean,
    isPassed: (turn: EntryGroup) => boolean,
): Turn | undefined {
    const place = turns.findLastIndex((turn) => isFound(turn) || !isPassed(turn));
    const turn = turns[place];

    return turn !== undefined && isFound(turn) ? turn : undefined;
}

function isGroupedWith(previous: ChatEntryData, entry: ChatEntryData): boolean {
    if (previous.search || entry.search)
        return Boolean(previous.search && entry.search && previous.actorId === entry.actorId);
    if (previous.type === "agent-message") return entry.type === "agent-message";
    if (previous.moment) return previous.actorId === entry.actorId && previous.moment.about === entry.moment?.about;

    return previous.groupLine !== null && previous.groupLine === entry.groupLine;
}

function isStepTurn(turn: EntryGroup): boolean {
    return isStep(turn.entry) && turn.entry.groupLine === null;
}

function isPassedBySteps(turn: EntryGroup): boolean {
    return typeOf(turn) === "message";
}

function isAbout(turn: EntryGroup, agentId: string): boolean {
    return turn.marks.some((mark) => mark.subagentMessage?.agentId === agentId);
}

function typeOf(turn: EntryGroup): string | undefined {
    return turn.entry.subagentMessage?.type;
}

function agentOf(turn: EntryGroup): string | undefined {
    return turn.entry.subagentMessage?.agentId;
}

function never(): boolean {
    return false;
}
