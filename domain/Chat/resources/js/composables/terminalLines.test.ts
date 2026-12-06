import { describe, expect, it } from "vitest";
import type { TerminalFragmentData } from "@generated/types/chat";
import { terminalLines } from "./terminalLines";

function fragment(stream: TerminalFragmentData["stream"], start: number, bytes: number[]): TerminalFragmentData {
    return {
        fragmentKey: stream + ":" + start,
        stream,
        startByte: start,
        endByte: start + bytes.length,
        bytesBase64: btoa(String.fromCharCode(...bytes)),
    };
}

describe("terminalLines", () => {
    it("decodes a scalar across blocks and counts CR and LF as separate bytes", () => {
        const first = fragment("stdout", 0, [0xe2, 0x82]);
        const second = fragment("stdout", 2, [0xac, 13, 10, 10, 65]);
        const error = fragment("stderr", 0, [66]);

        expect(terminalLines([second, error, first], true, false)).toEqual([
            { key: "stdout:0", stream: "stdout", byte: 0, text: "€\\x0D", partial: false },
            { key: "stdout:5", stream: "stdout", byte: 5, text: "", partial: false },
            { key: "stdout:6", stream: "stdout", byte: 6, text: "A", partial: false },
            { key: "stderr:0", stream: "stderr", byte: 0, text: "B", partial: false },
        ]);
    });

    it("keeps an incomplete scalar provisional and escapes all high bytes on an invalid final line", () => {
        const first = fragment("stdout", 0, [0xc3, 0xa9, 0xe2]);

        expect(terminalLines([first], false, false)[0]).toMatchObject({ text: "é", partial: true });
        expect(terminalLines([first], true, false)[0]).toMatchObject({ text: "\\xC3\\xA9\\xE2", partial: false });
    });

    it("strips dock controls and caps a displayed line", () => {
        const bytes = [27, 91, 51, 49, 109, ...Array<number>(600).fill(65), 7];

        expect(terminalLines([fragment("stderr", 0, bytes)], true, true)[0].text).toBe("A".repeat(500));
    });
});
