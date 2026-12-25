import { describe, expect, it } from "vitest";
import type { ChatEntry } from "../../chatEntries";
import { spaceBelowTurn, turnsOf } from "./chatTurns";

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

describe("spaceBelowTurn", () => {
    it("is smallest inside a run and largest under steps", () => {
        const turns = turnsOf([message("1", "ada"), message("2", "ada"), step("3")], NOW);

        expect(turns.map((_, index) => spaceBelowTurn(turns, index))).toEqual(["mb-0", "mb-2", "mb-6"]);
    });
});
