import { describe, expect, it } from "vitest";
import type { ChatEntry } from "../../chatEntries";
import { keepSameSet, keepSameTurns, spaceBelowTurn, turnsOf } from "./chatTurns";

const NOW = new Date("2026-12-24T09:00:00Z");
const AT = "2026-12-24T08:59:00Z";

function message(id: string, actorId: string, isByViewer = false): ChatEntry {
    return { id, type: "message", actorId, isByViewer, at: AT } as ChatEntry;
}

function step(id: string): ChatEntry {
    return {
        id,
        type: "mark",
        actorId: "agent",
        at: AT,
        isBoundary: false,
        isInline: false,
        groupLine: null,
    } as ChatEntry;
}

describe("turnsOf", () => {
    it("names a speaker only where another one spoke before, and only with several of them", () => {
        const alone = turnsOf([message("1", "me", true), message("2", "ada"), message("3", "ada")], NOW);
        const several = turnsOf(
            [message("1", "ada"), message("2", "ada"), message("3", "ben"), message("4", "ada")],
            NOW,
        );

        expect(alone.map(({ showsName }) => showsName)).toEqual([false, false, false]);
        expect(several.map(({ showsName }) => showsName)).toEqual([true, false, true, true]);
    });

    it("joins the messages of one author in a run and marks the newest message", () => {
        const turns = turnsOf([message("1", "ada"), message("2", "ada"), step("3"), step("4")], NOW);

        expect(turns.map(({ marks }) => marks.map(({ id }) => id))).toEqual([["1"], ["2"], ["3", "4"]]);
        expect(turns.map(({ continuesRun }) => continuesRun)).toEqual([false, true, false]);
        expect(turns.map(({ isNewest }) => isNewest)).toEqual([false, true, false]);
    });
});

describe("keepSameTurns", () => {
    it("gives every turn but the one a step joined the object of before", () => {
        const entries = Array.from({ length: 100 }, (_, index) => message(`${index}`, index % 2 === 0 ? "ada" : "ben"));
        const before = turnsOf([...entries, step("first")], NOW);
        const after = keepSameTurns(turnsOf([...entries, before[100].entry, step("second")], NOW), before);

        expect(after.filter((turn, index) => turn !== before[index])).toEqual([after[100]]);
        expect(after[100].marks.map(({ id }) => id)).toEqual(["first", "second"]);
    });

    it("makes a new turn once its entry or what stands beside it changed", () => {
        const [first, second] = [message("1", "ada"), message("2", "ada")];
        const before = turnsOf([first, second], NOW);
        const after = keepSameTurns(turnsOf([{ ...first }, second, message("3", "ada")], NOW), before);

        expect(after.map((turn, index) => turn === before[index])).toEqual([false, false, false]);
    });
});

describe("keepSameSet", () => {
    it("gives the set of before only while it holds the same", () => {
        const before = new Set(["1", "2"]);

        expect(keepSameSet(new Set(["2", "1"]), before)).toBe(before);
        expect([...keepSameSet(new Set(["1", "3"]), before)]).toEqual(["1", "3"]);
    });
});

describe("spaceBelowTurn", () => {
    it("is smallest inside a run and largest under steps", () => {
        const turns = turnsOf([message("1", "ada"), message("2", "ada"), step("3")], NOW);

        expect(turns.map((_, index) => spaceBelowTurn(turns, index))).toEqual(["mb-0", "mb-2", "mb-6"]);
    });
});
