import { describe, expect, it } from "vitest";
import { joinEntries } from "./chatEntries";
import type { ChatEntryData } from "@generated/types/chat";

function entry(number: number, text = `Entry ${number}`): ChatEntryData {
    return { id: `e${number}`, position: `p${number}`, text } as ChatEntryData;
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
