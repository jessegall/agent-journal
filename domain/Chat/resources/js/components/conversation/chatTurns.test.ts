import { describe, expect, it } from "vitest";
import { joinStep, type ChatEntry, type SavedEntry } from "../../chatEntries";
import { continueTurns, keepSameSet, keepSameTurns, spaceBelowTurn, turnsOf } from "./chatTurns";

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

describe("continueTurns", () => {
    /** The entries at places one after another, and how often something of them was looked at. */
    function watched(entries: ChatEntry[]) {
        let looks = 0;

        const seen = entries.map(
            (entry, index) =>
                new Proxy({ ...entry, position: `p${String(index).padStart(5, "0")}` } as SavedEntry, {
                    get: (target, name, receiver) => {
                        looks += 1;

                        return Reflect.get(target, name, receiver);
                    },
                }),
        );

        return {
            entries: seen,
            looksDuring: (act: () => void) => {
                looks = 0;
                act();

                return looks;
            },
        };
    }

    /** A thousand entries: a message and then nine steps, over and over. */
    function longChat() {
        return watched(
            Array.from({ length: 1000 }, (_, index) =>
                index % 10 === 0 ? message(`${index}`, "ada") : step(`${index}`),
            ),
        );
    }

    it("looks at a few entries for a new step and for one that changed, however long the chat is", () => {
        const { entries, looksDuring } = longChat();
        const before = continueTurns(undefined, entries, NOW);
        const added = { ...step("new"), position: "p01000" } as SavedEntry;
        const changed = { ...step("new"), position: "p01000", text: "Done" } as SavedEntry;
        let grown = entries;
        let after = before;

        const looks = looksDuring(() => {
            grown = joinStep(entries, added);
            after = continueTurns(before, grown, NOW);
            after = continueTurns(after, joinStep(grown, changed), NOW);
        });

        expect(looks).toBeLessThan(60);
        expect(after.turns.at(-1)?.marks.at(-1)).toBe(changed);
        expect(after.turns.slice(0, -1).every((turn, index) => turn === before.turns[index])).toBe(true);
    });

    it("gives the same turns as making them all anew, whatever comes, changes or goes at the end", () => {
        const start = [message("1", "ada"), step("2"), step("3"), message("4", "ben"), step("5")];
        const later: ChatEntry[][] = [
            [...start, step("6")],
            [...start.slice(0, -1), { ...step("5"), at: "2026-12-24T07:00:00Z" }, step("6")],
            [...start.slice(0, -1), step("7")],
            start.slice(0, -1),
            [...start, message("6", "ada"), step("7")],
            [...start, message("6", "cas")],
            start.slice(0, 2),
            start.slice(1),
            [step("0"), ...start],
        ];

        for (const entries of later) {
            const before = continueTurns(undefined, start, NOW);

            expect(continueTurns(before, entries, NOW).turns).toEqual(turnsOf(entries, NOW));
            expect(before.turns).toEqual(turnsOf(start, NOW));
        }
    });

    it("makes the turns anew on another day, as their times say which day it was", () => {
        const entries = [message("1", "ada"), step("2")];
        const before = continueTurns(undefined, entries, NOW);
        const tomorrow = new Date("2026-12-26T09:00:00Z");

        expect(continueTurns(before, entries, tomorrow).turns).toEqual(turnsOf(entries, tomorrow));
    });
});
