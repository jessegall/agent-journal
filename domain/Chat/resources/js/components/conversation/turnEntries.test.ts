import { expect, it } from "vitest";
import type { ChatEntryData, SubagentMessageData } from "@generated/types/chat";
import { turnToJoin, type EntryGroup } from "./turnEntries";

let count = 0;

function entryOf(given: Partial<ChatEntryData>): ChatEntryData {
    count++;

    return {
        id: `e${count}`,
        isBoundary: false,
        isInline: false,
        groupLine: null,
        moment: null,
        ...given,
    } as ChatEntryData;
}

const text = () => entryOf({ type: "message" });
const step = () => entryOf({ type: "mark" });

function subagent(type: SubagentMessageData["type"], agentId = "wren"): ChatEntryData {
    return entryOf({ type: "subagent-message", subagentMessage: { type, agentId } as SubagentMessageData });
}

function turnsOf(...entries: ChatEntryData[]): string[] {
    const turns: EntryGroup[] = [];

    for (const entry of entries) {
        const joined = turnToJoin(turns, entry);

        if (joined === undefined) turns.push({ entry, marks: [entry] });
        else joined.marks.push(entry);
    }

    return turns.map(({ entry, marks }) => {
        const name = entry.subagentMessage
            ? `${entry.subagentMessage.type} ${entry.subagentMessage.agentId}`
            : entry.type;

        return `${name} x${marks.length}`;
    });
}

it("keeps the messages with one subagent in one box and the steps in one fold between two texts", () => {
    const turns = turnsOf(text(), step(), subagent("message"), step(), subagent("message"), step(), step(), text());

    expect(turns).toEqual(["message x1", "mark x4", "message wren x2", "message x1"]);
});

it("starts new boxes after a text and gives each subagent its own", () => {
    const talk = subagent("message", "finch");
    const turns = turnsOf(subagent("message"), talk, subagent("message"), text(), subagent("message"));

    expect(turns).toEqual(["message wren x2", "message finch x1", "message x1", "message wren x1"]);
});

it("puts subagents started at once together, also with steps between, and never folds a start", () => {
    const turns = turnsOf(text(), step(), subagent("job"), step(), subagent("job", "finch"), step());

    expect(turns).toEqual(["message x1", "mark x1", "job wren x2", "mark x2"]);
});

it("puts cards that stand in the chat together, also with steps between, and never folds one", () => {
    const bar = () => entryOf({ type: "card", card: { standsInChat: true } as ChatEntryData["card"] });

    expect(turnsOf(text(), step(), bar(), step(), bar(), step(), text(), bar())).toEqual([
        "message x1",
        "mark x1",
        "card x2",
        "mark x2",
        "message x1",
        "card x1",
    ]);
});

it("never puts a message in a box above the report of the same subagent", () => {
    const turns = turnsOf(subagent("message"), subagent("report"), subagent("message"), step());

    expect(turns).toEqual(["message wren x1", "report wren x1", "message wren x1", "mark x1"]);
});

it("keeps reports in a row together", () => {
    const turns = turnsOf(subagent("report"), subagent("report", "finch"), step());

    expect(turns).toEqual(["report wren x2", "mark x1"]);
});

it("puts the answers to comments on one record together, and those on another apart", () => {
    const answer = (about: string) => entryOf({ type: "moment", moment: { about } as ChatEntryData["moment"] });

    expect(turnsOf(answer("task:1"), answer("task:1"), answer("task:2"), text())).toEqual([
        "moment x2",
        "moment x1",
        "message x1",
    ]);
});

it("keeps a user's comment separate from the next agent answer on the same record", () => {
    const moment = { about: "task:1" } as ChatEntryData["moment"];
    const comment = entryOf({ type: "moment", actorId: "user", moment });
    const answer = entryOf({ type: "moment", actorId: "agent", moment });

    expect(turnsOf(comment, answer)).toEqual(["moment x1", "moment x1"]);
});

it("joins only consecutive searches by the same actor", () => {
    const search = (actorId: string) =>
        entryOf({
            type: "mark",
            actorId,
            search: { words: "reminder", place: "in tasks", count: 0, hits: [] },
        });

    expect(turnsOf(search("one"), search("one"), search("two"), step(), search("two"))).toEqual([
        "mark x2",
        "mark x1",
        "mark x1",
        "mark x1",
    ]);
});
