import { isMessage, isOthersMessage, type ChatEntry } from "../../chatEntries";
import { timeLineOf } from "./chatTimes";
import { turnToJoin, type EntryGroup } from "./turnEntries";

/** What shows together in the conversation, with how it stands under the turn before it. */
export type ChatTurnGroup = EntryGroup & {
    continuesRun: boolean;
    isNewest: boolean;
    showsName: boolean;
    timeLine: string | null;
};

/** The entries as turns, in order, with the name and the time only where one differs from what stands above it. */
export function turnsOf(entries: readonly ChatEntry[], now: Date): ChatTurnGroup[] {
    const turns: ChatTurnGroup[] = [];
    const newestId = entries.findLast(isMessage)?.id;
    const hasSeveralOthers = new Set(entries.filter(isOthersMessage).map((entry) => entry.actorId)).size > 1;
    let previous: ChatEntry | undefined;
    let previousSpeaker: ChatEntry | undefined;

    for (const entry of entries) {
        const joined = turnToJoin(turns, entry);

        if (joined !== undefined) {
            joined.marks.push(entry);
        } else {
            const timeLine = timeLineOf(entry.at, previous?.at, now);

            turns.push({
                entry,
                marks: [entry],
                continuesRun: timeLine === null && isSameAuthorMessage(previous, entry),
                isNewest: entry.id === newestId,
                showsName: isNewSpeaker(previousSpeaker, entry, hasSeveralOthers),
                timeLine,
            });
        }

        previous = entry;
        if (isOthersMessage(entry)) previousSpeaker = entry;
    }

    return turns;
}

/** The turns, with the object of before for each one that stayed the same, so only a changed turn is drawn again. */
export function keepSameTurns(turns: ChatTurnGroup[], before: readonly ChatTurnGroup[]): ChatTurnGroup[] {
    const known = new Map(before.map((turn) => [turn.entry.id, turn]));

    return turns.map((turn) => {
        const earlier = known.get(turn.entry.id);

        return earlier !== undefined && isSameTurn(turn, earlier) ? earlier : turn;
    });
}

/** The set of before when it holds the same, so nothing that takes it is drawn again. */
export function keepSameSet(ids: ReadonlySet<string>, before: ReadonlySet<string> | undefined): ReadonlySet<string> {
    if (before === undefined || ids.size !== before.size) return ids;

    return [...ids].every((id) => before.has(id)) ? before : ids;
}

function isSameTurn(turn: ChatTurnGroup, earlier: ChatTurnGroup): boolean {
    return (
        turn.marks.length === earlier.marks.length &&
        turn.marks.every((mark, index) => mark === earlier.marks[index]) &&
        turn.entry === earlier.entry &&
        turn.continuesRun === earlier.continuesRun &&
        turn.isNewest === earlier.isNewest &&
        turn.showsName === earlier.showsName &&
        turn.timeLine === earlier.timeLine
    );
}

/** The class of the space under the turn, which is smallest between messages of one run. */
export function spaceBelowTurn(turns: readonly ChatTurnGroup[], index: number): string {
    const turn = turns[index];
    const next = turns[index + 1];

    if (isWorkTurn(turn) || isWorkTurn(next)) return "mb-4";
    if (turn?.entry.type !== "message" && turn?.entry.type !== "writing") return "mb-6";

    return next?.continuesRun === true ? "mb-0" : "mb-2";
}

/** Whether the turn shows what an agent and its children wrote each other, whose branches span the space around it. */
function isWorkTurn(turn: ChatTurnGroup | undefined): boolean {
    return turn?.entry.type === "work-message";
}

function isNewSpeaker(previousSpeaker: ChatEntry | undefined, entry: ChatEntry, hasSeveralOthers: boolean): boolean {
    if (!isOthersMessage(entry)) return false;

    return previousSpeaker === undefined ? hasSeveralOthers : previousSpeaker.actorId !== entry.actorId;
}

function isSameAuthorMessage(previous: ChatEntry | undefined, entry: ChatEntry): boolean {
    return previous !== undefined && hasWords(previous) && hasWords(entry) && previous.actorId === entry.actorId;
}

function hasWords(entry: ChatEntry): boolean {
    return entry.type === "message" || entry.type === "writing";
}
