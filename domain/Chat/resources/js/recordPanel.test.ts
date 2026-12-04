import { describe, expect, it } from "vitest";
import type { ConsoleOutputNode, DockCardEnvelope } from "@shared/dockCards";
import { bodyParts, hasContent, iconStatusOf, isFlush, openedRecordOf } from "./recordPanel";

function card(id: string, finishedAt: string | null): DockCardEnvelope {
    return {
        version: 1,
        placementId: `line-${id}`,
        source: { type: "sequences.sequence-run", id },
        accessibleName: `Run ${id}`,
        header: {
            title: `Run ${id}`,
            icon: "term",
            state: null,
            details: [{ type: "duration", key: "duration", startedAt: "2026-11-22T13:00:00Z", finishedAt }],
        },
        open: null,
        root: { type: "stack", key: "root", children: [{ type: "subtitle", key: "line", text: "Step 1" }] },
    };
}

describe("openedRecordOf", () => {
    it("opens the newest running record, keeps it shut once closed, and lets it go when it ends", () => {
        const running = card("r1", null);
        const ended = card("r1", "2026-11-22T13:05:00Z");

        expect(openedRecordOf([running], null, [])).toEqual(running);
        expect(openedRecordOf([running], null, ["sequences.sequence-run:r1"])).toBeNull();
        expect(openedRecordOf([running, ended], null, [])).toBeNull();
    });

    it("shows the record the user chose, as its newest card says", () => {
        const ended = card("r2", "2026-11-22T13:05:00Z");

        expect(openedRecordOf([card("r2", null), ended], "sequences.sequence-run:r2", [])).toEqual(ended);
    });
});

describe("hasContent", () => {
    it("shows parts under the header only for a card whose root holds some", () => {
        const withPart = card("r3", null);
        const emptyRoot: DockCardEnvelope = { ...withPart, root: { type: "stack", key: "root", children: [] } };
        const headerOnly: DockCardEnvelope = { ...withPart, root: null };

        expect(hasContent(withPart)).toBe(true);
        expect(hasContent(emptyRoot)).toBe(false);
        expect(hasContent(headerOnly)).toBe(false);
    });
});

describe("bodyParts", () => {
    it("lists the root stack's parts, the terminal flush and every other part padded", () => {
        const output: ConsoleOutputNode = {
            type: "console-output",
            key: "output",
            stream: "stderr",
            lines: ["x"],
            isTruncated: false,
            open: null,
        };
        const withTerminal: DockCardEnvelope = {
            ...card("r4", null),
            root: { type: "stack", key: "root", children: [{ type: "subtitle", key: "line", text: "Step 1" }, output] },
        };

        expect(bodyParts(withTerminal).map((part) => [part.key, isFlush(part)])).toEqual([
            ["line", false],
            ["output", true],
        ]);
        expect(bodyParts({ ...withTerminal, root: null })).toEqual([]);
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
