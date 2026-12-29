import type { ChatMarkEntryData, WorkMessageData, WorkMessageEntryData } from "@generated/types/chat";
import { standsInChat, type ChatEntry } from "../../chatEntries";

/** The entries of one turn: what follows each other of one sort shows together. */
export type EntryGroup = { entry: ChatEntry; marks: ChatEntry[] };

/**
 * The turn the entry joins; undefined when it starts a turn of its own. Between two texts there is one box for the
 * messages with each child, one place for the children started, one for the cards that stand in the chat and one
 * fold of steps. A start and such a card are never folded: the steps after them are a fold of their own.
 */
export function turnToJoin<Turn extends EntryGroup>(turns: readonly Turn[], entry: ChatEntry): Turn | undefined {
    const last = turns.at(-1);

    if (last === undefined) return undefined;
    if (entry.type === "work-message") return workTurnToJoin(turns, entry);
    if (standsInChat(entry)) return findBack(turns, (turn) => standsInChat(turn.entry), isStepTurn);
    if (isStep(entry) && entry.groupLine === null) return findBack(turns, isStepTurn, isPassedBySteps);

    return isGroupedWith(last.entry, entry) ? last : undefined;
}

/** The cards of the turn that stand in the chat itself, looked for once in each turn. */
export const cardsIn = keptPerTurn((turn) => turn.marks.filter(standsInChat));

/** What the children and the agent wrote each other in the turn, looked for once in each turn. */
export const workMessagesIn = keptPerTurn((turn) =>
    turn.marks.filter((mark): mark is WorkMessageEntryData => mark.type === "work-message"),
);

/** The answer about a turn, kept for as long as the turn is the same object. */
function keptPerTurn<Answer>(answerOf: (turn: EntryGroup) => Answer): (turn: EntryGroup) => Answer {
    const kept = new WeakMap<EntryGroup, Answer>();

    return (turn) => {
        const known = kept.get(turn) ?? answerOf(turn);

        kept.set(turn, known);

        return known;
    };
}

export function isStep(entry: ChatEntry): entry is ChatMarkEntryData {
    return entry.type === "mark" && !entry.search && !entry.isBoundary && !entry.isInline;
}

function workTurnToJoin<Turn extends EntryGroup>(
    turns: readonly Turn[],
    { message: { type, agentId } }: WorkMessageEntryData,
): Turn | undefined {
    if (type === "job") return findBack(turns, (turn) => typeOf(turn) === "job", isStepTurn);
    if (type === "report") return findBack(turns, (turn) => typeOf(turn) === "report", never);
    return findBack(
        turns,
        (turn) => typeOf(turn) === "message" && agentOf(turn) === agentId,
        (turn) =>
            typeOf(turn) === "message" || isStepTurn(turn) || (typeOf(turn) !== undefined && !isAbout(turn, agentId)),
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

function isGroupedWith(previous: ChatEntry, entry: ChatEntry): boolean {
    if (previous.type === "agent-message") return entry.type === "agent-message";

    if (previous.type === "moment" && entry.type === "moment") {
        return previous.actorId === entry.actorId && previous.moment.about === entry.moment.about;
    }

    return previous.type === "mark" && entry.type === "mark" && isSameLine(previous, entry);
}

/** Whether the lines fold together: searches of one actor, or lines of one sort. */
function isSameLine(previous: ChatMarkEntryData, entry: ChatMarkEntryData): boolean {
    if (previous.search || entry.search) {
        return Boolean(previous.search && entry.search && previous.actorId === entry.actorId);
    }

    return previous.groupLine !== null && previous.groupLine === entry.groupLine;
}

function isStepTurn(turn: EntryGroup): boolean {
    return isStep(turn.entry) && turn.entry.groupLine === null;
}

function isPassedBySteps(turn: EntryGroup): boolean {
    return typeOf(turn) === "message" || turn.entry.type === "bulk-message";
}

function isAbout(turn: EntryGroup, agentId: string): boolean {
    return turn.marks.some((mark) => messageOf(mark)?.agentId === agentId);
}

function typeOf(turn: EntryGroup): string | undefined {
    return messageOf(turn.entry)?.type;
}

function agentOf(turn: EntryGroup): string | undefined {
    return messageOf(turn.entry)?.agentId;
}

function messageOf(entry: ChatEntry): WorkMessageData | undefined {
    return entry.type === "work-message" ? entry.message : undefined;
}

function never(): boolean {
    return false;
}
