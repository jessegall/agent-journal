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

/** The class of the space under the turn, which is smallest between messages of one run. */
export function spaceBelowTurn(turns: readonly ChatTurnGroup[], index: number): string {
    const turn = turns[index];
    const next = turns[index + 1];

    if (isSubagentTurn(turn) || isSubagentTurn(next)) return "mb-4";
    if (turn?.entry.type !== "message") return "mb-6";

    return next?.continuesRun === true ? "mb-0" : "mb-2";
}

/** Whether the turn shows what an agent and its subagents wrote each other, whose branches span the space around it. */
function isSubagentTurn(turn: ChatTurnGroup | undefined): boolean {
    return turn?.entry.type === "subagent-message";
}

function isNewSpeaker(previousSpeaker: ChatEntry | undefined, entry: ChatEntry, hasSeveralOthers: boolean): boolean {
    if (!isOthersMessage(entry)) return false;

    return previousSpeaker === undefined ? hasSeveralOthers : previousSpeaker.actorId !== entry.actorId;
}

function isSameAuthorMessage(previous: ChatEntry | undefined, entry: ChatEntry): boolean {
    return previous?.type === "message" && entry.type === "message" && previous.actorId === entry.actorId;
}
