import { describe, expect, it } from "vitest";
import type { TerminalFragmentData } from "@generated/types/chat";
import { contiguousEnds, terminalLines } from "./terminalLines";

function fragment(stream: TerminalFragmentData["stream"], start: number, text: string): TerminalFragmentData {
    return {
        fragmentKey: stream + ":" + start,
        stream,
        startByte: start,
        endByte: start + text.length,
        bytesBase64: btoa(text),
    };
}

describe("terminal continuity by byte offset", () => {
    it("completes a line once when a fetched fragment overlaps the bytes already held", () => {
        const held = fragment("stdout", 2, "llo");
        const fetched = fragment("stdout", 0, "hel");

        const lines = terminalLines([held, fetched], true, false);

        expect(lines).toEqual([{ key: "stdout:0", stream: "stdout", byte: 0, text: "hello", partial: false }]);
        expect(contiguousEnds([held, fetched]).get("stdout")).toBe(5);
    });

    it("keeps stderr on its own end", () => {
        const fragments = [fragment("stdout", 0, "hello"), fragment("stderr", 0, "oops")];

        expect(contiguousEnds(fragments)).toEqual(new Map([["stdout", 5], ["stderr", 4]]));
    });

    it("does not advance the accepted end past a gap and keeps the prefix and the suffix apart", () => {
        const prefix = fragment("stdout", 0, "hello");
        const suffix = fragment("stdout", 7, "xy");

        expect(contiguousEnds([prefix, suffix]).get("stdout")).toBe(5);
        expect(terminalLines([prefix, suffix], false, false)).toEqual([
            { key: "stdout:0", stream: "stdout", byte: 0, text: "hello", partial: true },
            { key: "stdout:7", stream: "stdout", byte: 7, text: "xy", partial: true },
        ]);
    });

    it("joins the suffix once the missing bytes arrive", () => {
        const fragments = [fragment("stdout", 0, "hello"), fragment("stdout", 7, "xy"), fragment("stdout", 5, " w")];

        expect(contiguousEnds(fragments).get("stdout")).toBe(9);
        expect(terminalLines(fragments, true, false)).toEqual([
            { key: "stdout:0", stream: "stdout", byte: 0, text: "hello wxy", partial: false },
        ]);
    });
});
