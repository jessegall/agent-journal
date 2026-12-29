import { expect, it } from "vitest";
import type { TalkData } from "@generated/types/chat";
import type { ChatEntry } from "../../chatEntries";
import { turnToJoin, type EntryGroup } from "./turnEntries";

let count = 0;

function entryOf(given: object): ChatEntry {
    count++;

    return {
        id: `e${count}`,
        isBoundary: false,
        isInline: false,
        groupLine: null,
        ...given,
    } as ChatEntry;
}

const text = () => entryOf({ type: "message" });
const step = () => entryOf({ type: "mark" });

function child(type: TalkData["type"], agentId = "wren", writer = "juniper"): ChatEntry {
    return entryOf({ type: "talk", actorId: writer, message: { type, agentId, between: `juniper ${agentId}` } });
}

function turnsOf(...entries: ChatEntry[]): string[] {
    const turns: EntryGroup[] = [];

    for (const entry of entries) {
        const joined = turnToJoin(turns, entry);

        if (joined === undefined) turns.push({ entry, marks: [entry] });
        else joined.marks.push(entry);
    }

    return turns.map(({ entry, marks }) => {
        const name = entry.type === "talk" ? `${entry.message.type} ${entry.message.agentId}` : entry.type;

        return `${name} x${marks.length}`;
    });
}

it("keeps the messages with one child in one box and the steps in one fold between two texts", () => {
    const turns = turnsOf(text(), step(), child("message"), step(), child("message"), step(), step(), text());

    expect(turns).toEqual(["message x1", "mark x4", "message wren x2", "message x1"]);
});

it("starts new boxes after a text and gives each child its own", () => {
    const talk = child("message", "finch");
    const turns = turnsOf(child("message"), talk, child("message"), text(), child("message"));

    expect(turns).toEqual(["message wren x2", "message finch x1", "message x1", "message wren x1"]);
});

it("puts children started at once together, also with steps between, and never folds a start", () => {
    const turns = turnsOf(text(), step(), child("job"), step(), child("job", "finch"), step());

    expect(turns).toEqual(["message x1", "mark x1", "job wren x2", "mark x2"]);
});

it("puts cards that stand in the chat together, also with steps between, and never folds one", () => {
    const bar = () => entryOf({ type: "card", card: { standsInChat: true } });

    expect(turnsOf(text(), step(), bar(), step(), bar(), step(), text(), bar())).toEqual([
        "message x1",
        "mark x1",
        "card x2",
        "mark x2",
        "message x1",
        "card x1",
    ]);
});

it("never puts a message in a box above the report of the same child", () => {
    const turns = turnsOf(child("message"), child("report"), child("message"), step());

    expect(turns).toEqual(["message wren x1", "report wren x1", "message wren x1", "mark x1"]);
});

it("keeps reports in a row together", () => {
    const turns = turnsOf(child("report"), child("report", "finch"), step());

    expect(turns).toEqual(["report wren x2", "mark x1"]);
});

it("puts the answers to comments on one record together, and those on another apart", () => {
    const answer = (about: string) => entryOf({ type: "moment", moment: { about } });

    expect(turnsOf(answer("task:1"), answer("task:1"), answer("task:2"), text())).toEqual([
        "moment x2",
        "moment x1",
        "message x1",
    ]);
});

it("keeps a user's comment separate from the next agent answer on the same record", () => {
    const moment = { about: "task:1" };
    const comment = entryOf({ type: "moment", actorId: "user", moment });
    const answer = entryOf({ type: "moment", actorId: "agent", moment });

    expect(turnsOf(comment, answer)).toEqual(["moment x1", "moment x1"]);
});

it("joins only consecutive searches by the same actor", () => {
    const search = (actorId: string) =>
        entryOf({
            type: "mark",
            actorId,
            search: { words: "reminder", place: "in tasks", count: 0, hits: [], isOfMessages: false },
        });

    expect(turnsOf(search("one"), search("one"), search("two"), step(), search("two"))).toEqual([
        "mark x2",
        "mark x1",
        "mark x1",
        "mark x1",
    ]);
});

it("lets steps go on in one fold past a message to several agents, and starts a new box for an answer under it", () => {
    const bulk = entryOf({ type: "bulk-message" });
    const turns = turnsOf(child("message"), step(), bulk, step(), child("message"));

    expect(turns).toEqual(["message wren x1", "mark x2", "bulk-message x1", "message wren x1"]);
});

it("never folds a message away under the answer of the other one", () => {
    const turns = turnsOf(child("message"), child("message", "wren", "wren"), child("message"), step());

    expect(turns).toEqual(["message wren x1", "message wren x1", "message wren x1", "mark x1"]);
});

it("folds what one writes in a row, also past what agents elsewhere write each other", () => {
    const turns = turnsOf(child("message"), child("message", "finch"), child("message"), step());

    expect(turns).toEqual(["message wren x2", "message finch x1", "mark x1"]);
});
