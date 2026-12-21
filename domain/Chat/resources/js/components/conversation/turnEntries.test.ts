import { expect, it } from "vitest";
import type { ChatEntryData, SubagentMessageData } from "@generated/types/chat";
import { turnToJoin, type EntryGroup } from "./turnEntries";

let count = 0;

function entryOf(given: Partial<ChatEntryData>): ChatEntryData {
    count++;

    return { id: `e${count}`, isBoundary: false, isInline: false, groupLine: null, ...given } as ChatEntryData;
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

it("puts jobs given at once together, also with the steps that gave them between", () => {
    const turns = turnsOf(text(), step(), subagent("job"), step(), subagent("job", "finch"), step());

    expect(turns).toEqual(["message x1", "mark x3", "job wren x2"]);
});

it("never puts a message in a box above the report of the same subagent", () => {
    const turns = turnsOf(subagent("message"), subagent("report"), subagent("message"), step());

    expect(turns).toEqual(["message wren x1", "report wren x1", "message wren x1", "mark x1"]);
});

it("keeps reports in a row together, and an end apart", () => {
    const turns = turnsOf(subagent("report"), subagent("report", "finch"), subagent("end", "heron"), step());

    expect(turns).toEqual(["report wren x2", "end heron x1", "mark x1"]);
});
