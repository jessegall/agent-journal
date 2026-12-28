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

/** The turns of a chat with the entries and the day they were made of, by which the next ones go on from them. */
export type MadeTurns = { entries: readonly ChatEntry[]; day: string; turns: ChatTurnGroup[] };

/** The entries as turns, in order, with the name and the time only where one differs from what stands above it. */
export function turnsOf(entries: readonly ChatEntry[], now: Date): ChatTurnGroup[] {
    return addTurns([], entries, 0, now);
}

/**
 * The entries as turns, which go on from the ones before: while no message came, went or changed, only the entries from
 * the first other one on are looked at, and every turn before them stays the same object.
 */
export function continueTurns(before: MadeTurns | undefined, entries: readonly ChatEntry[], now: Date): MadeTurns {
    const day = now.toDateString();
    const made = before?.day === day ? before : undefined;
    const start = made === undefined ? 0 : firstChangeIn(entries, made.entries);
    const gone = made?.entries.slice(start) ?? [];

    if (made === undefined || start === 0 || [...gone, ...entries.slice(start)].some(isMessage)) {
        return { entries, day, turns: keepSameTurns(turnsOf(entries, now), before?.turns ?? []) };
    }

    return { entries, day, turns: addTurns(turnsWithout(made.turns, new Set(gone)), entries, start, now) };
}

/** Where the entries are others than before; at their end when they only go on. */
function firstChangeIn(entries: readonly ChatEntry[], before: readonly ChatEntry[]): number {
    const place = before.findIndex((entry, index) => entry !== entries[index]);

    return place === -1 ? before.length : place;
}

/** The turns without the entries that are gone, which are the newest ones. */
function turnsWithout(turns: readonly ChatTurnGroup[], gone: ReadonlySet<ChatEntry>): ChatTurnGroup[] {
    const kept = [...turns];
    let left = gone.size;

    for (let index = kept.length - 1; left > 0 && index >= 0; index -= 1) {
        const marks = kept[index].marks.filter((mark) => !gone.has(mark));

        left -= kept[index].marks.length - marks.length;

        if (marks.length === 0) kept.splice(index, 1);
        else if (marks.length < kept[index].marks.length) kept[index] = { ...kept[index], marks };
    }

    return kept;
}

/** The turns with the entries from the start on added; a turn they are given with is copied before it changes. */
function addTurns(turns: ChatTurnGroup[], entries: readonly ChatEntry[], start: number, now: Date): ChatTurnGroup[] {
    const added = entries.slice(start);
    const newestId = added.findLast(isMessage)?.id;
    const hasSeveralOthers = new Set(added.filter(isOthersMessage).map((entry) => entry.actorId)).size > 1;
    const changed = new Set<ChatTurnGroup>();
    let previous = entries[start - 1] as ChatEntry | undefined;
    let previousSpeaker: ChatEntry | undefined;

    for (const entry of added) {
        const joined = turnToJoin(turns, entry);

        if (joined !== undefined && changed.has(joined)) {
            joined.marks.push(entry);
        } else if (joined !== undefined) {
            const grown = { ...joined, marks: [...joined.marks, entry] };

            turns[turns.lastIndexOf(joined)] = grown;
            changed.add(grown);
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
