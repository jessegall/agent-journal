import { describe, expect, it } from "vitest";
import type { ConsoleOutputNode, DockCardEnvelope } from "@shared/dockCards";
import { bodyElements, hasContent, iconStatusOf, isFlush, openedRecordOf } from "./recordPanel";

function card(id: string, finishedAt: string | null): DockCardEnvelope {
    return {
        version: 1,
        entryId: `line-${id}`,
        source: { type: "sequences.sequence-run", id },
        accessibleName: `Run ${id}`,
        header: {
            title: `Run ${id}`,
            value: "",
            icon: "term",
            state: null,
            details: [{ type: "duration", key: "duration", startedAt: "2026-11-22T13:00:00Z", finishedAt }],
            width: "fitted",
        },
        open: null,
        root: { type: "stack", key: "root", children: [{ type: "subtitle", key: "line", text: "Step 1" }] },
    };
}

describe("openedRecordOf", () => {
    it("opens nothing by itself, not even a record that still runs", () => {
        expect(openedRecordOf([card("r1", null)], null)).toBeNull();
    });

    it("shows the record the user chose, as its newest card says", () => {
        const ended = card("r2", "2026-11-22T13:05:00Z");

        expect(openedRecordOf([card("r2", null), ended], "sequences.sequence-run:r2")).toEqual(ended);
    });
});

describe("hasContent", () => {
    it("shows elements under the header only for a card whose root holds some", () => {
        const withElement = card("r3", null);
        const emptyRoot: DockCardEnvelope = { ...withElement, root: { type: "stack", key: "root", children: [] } };
        const headerOnly: DockCardEnvelope = { ...withElement, root: null };

        expect(hasContent(withElement)).toBe(true);
        expect(hasContent(emptyRoot)).toBe(false);
        expect(hasContent(headerOnly)).toBe(false);
    });
});

describe("bodyElements", () => {
    it("lists the root stack's elements, the terminal flush and every other element padded", () => {
        const output: ConsoleOutputNode = {
            type: "console-output",
            key: "output",
            stream: "stderr",
            blocks: [{ stream: "stderr", lines: ["x"], isLastLineOpen: false }],
            earlier: null,
            later: null,
            open: null,
        };
        const withTerminal: DockCardEnvelope = {
            ...card("r4", null),
            root: { type: "stack", key: "root", children: [{ type: "subtitle", key: "line", text: "Step 1" }, output] },
        };

        expect(bodyElements(withTerminal).map((element) => [element.key, isFlush(element)])).toEqual([
            ["line", false],
            ["output", true],
        ]);
        expect(bodyElements({ ...withTerminal, root: null })).toEqual([]);
    });
});

describe("iconStatusOf", () => {
    it("takes a state's own mark, and reads one from its tone when it has none", () => {
        expect(iconStatusOf({ type: "state-label", key: "state", text: "Running", tone: "note", mark: "busy" })).toBe(
            "busy",
        );
        expect(iconStatusOf({ type: "state-label", key: "state", text: "Done", tone: "good", mark: null })).toBe(
            "done",
        );
        expect(iconStatusOf({ type: "state-label", key: "state", text: "Waiting", tone: "muted", mark: null })).toBe(
            "ended",
        );
        expect(iconStatusOf({ type: "state-label", key: "state", text: "Broken", tone: "danger", mark: null })).toBe(
            "failed",
        );
    });
});
