import { describe, expect, it } from "vitest";
import { joinChanges, joinEntries, joinReceiver, joinWriting, type SavedEntry } from "./chatEntries";

function entry(number: number, text = `Entry ${number}`): SavedEntry {
    return { id: `e${number}`, position: `p${number}`, text } as SavedEntry;
}

const entries = [entry(2), entry(3), entry(4)];

describe("joinEntries", () => {
    it("puts older and newer entries at their place, each once", () => {
        const older = joinEntries(entries, { items: [entry(1), entry(2)], previousPosition: null, isAtEnd: false });
        const newer = joinEntries(entries, { items: [entry(4), entry(5)], previousPosition: "p3", isAtEnd: true });

        expect(older?.map((joined) => joined.id)).toEqual(["e1", "e2", "e3", "e4"]);
        expect(newer?.map((joined) => joined.id)).toEqual(["e2", "e3", "e4", "e5"]);
    });

    it("takes what changed, and drops what is gone from the page that was read again", () => {
        const page = { items: [entry(2), entry(4, "Changed")], previousPosition: "p1", isAtEnd: true };
        const joined = joinEntries(entries, page);

        expect(joined?.map((shown) => shown.text)).toEqual(["Entry 2", "Changed"]);
    });

    it("joins nothing when entries are missing between the two", () => {
        expect(joinEntries(entries, { items: [entry(9)], previousPosition: "p8", isAtEnd: true })).toBeNull();
    });
});

describe("joinChanges", () => {
    it("takes a changed entry and a new one at their places and keeps the others that still stand", () => {
        const items = [entry(3, "Changed"), entry(5)];
        const keptIds = ["e2", "e3", "e4", "e5"];
        const changes = { items, keptIds, chatKey: "c1", previousPosition: "p1", changeCursor: "" };
        const joined = joinChanges(entries, changes);

        expect(joined?.map((shown) => shown.text)).toEqual(["Entry 2", "Changed", "Entry 4", "Entry 5"]);
    });

    it("drops an entry after the previous position that is not kept, and keeps one before it", () => {
        const changes = { items: [], keptIds: ["e4"], chatKey: "c1", previousPosition: "p2", changeCursor: "next" };

        expect(joinChanges(entries, changes)?.map((shown) => shown.id)).toEqual(["e2", "e4"]);
    });

    it("joins nothing when entries are missing between the two", () => {
        const changes = { items: [entry(9)], keptIds: ["e9"], chatKey: "c1", previousPosition: "p8", changeCursor: "" };

        expect(joinChanges(entries, changes)).toBeNull();
    });
});

describe("joinReceiver", () => {
    const receiver = (messageId: string, state: string) =>
        ({ messageId, delivery: { state } }) as unknown as Parameters<typeof joinReceiver>[1]["receiver"];
    const card = { ...entry(1), type: "bulk-message", bulkId: "b1", receivers: [receiver("m1", "delivered")] };
    const statesAfter = (messageId: string, bulkId = "b1") => {
        const shown = { bulkId, receiver: receiver(messageId, "read") };
        const [joined] = joinReceiver([card as unknown as SavedEntry], shown);

        return joined.type === "bulk-message" ? joined.receivers.map(({ delivery }) => delivery.state) : null;
    };

    it("changes the line of an agent in its place, adds a new one under the others, and leaves another card", () => {
        expect(statesAfter("m1")).toEqual(["read"]);
        expect(statesAfter("m2")).toEqual(["delivered", "read"]);
        expect(statesAfter("m2", "other")).toEqual(["delivered"]);
    });
});

describe("joinWriting", () => {
    const written = { position: "p2,", actorId: "agent", blocks: [] };

    it("puts a text the agent writes where its message will be, above what came in after it began", () => {
        const live = joinWriting(entries, [written]).map(({ id }) => id);
        const saved = joinEntries(entries, {
            items: [{ ...entry(2), id: "saved", position: "p2,saved" }, entry(3), entry(4)],
            previousPosition: "p2",
            isAtEnd: true,
        });

        expect(live).toEqual(["e2", "writing-p2,", "e3", "e4"]);
        expect(saved?.map(({ id }) => id)).toEqual(["e2", "saved", "e3", "e4"]);
    });

    it("leaves out a text without anything after it, which stands under the chat", () => {
        expect(joinWriting(entries, [{ ...written, position: "p5" }])).toEqual(entries);
    });
});
