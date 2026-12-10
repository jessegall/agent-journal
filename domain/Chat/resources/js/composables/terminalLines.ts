import type { TerminalFragmentData } from "@generated/types/chat";

const streams = ["stdout", "merged", "stderr"] as const;

export type TerminalLine = {
    key: string;
    stream: TerminalFragmentData["stream"];
    byte: number;
    text: string;
    partial: boolean;
};

function escapedByte(byte: number): string {
    return "\\x" + byte.toString(16).padStart(2, "0").toUpperCase();
}

function escapeControls(text: string): string {
    return [...text].map((character) => {
        const byte = character.charCodeAt(0);
        return (byte < 32 && byte !== 9) || byte === 127 ? escapedByte(byte) : character;
    }).join("");
}

function decode(bytes: Uint8Array, provisional: boolean): string {
    const decoder = new TextDecoder("utf-8", { fatal: true, ignoreBOM: true });
    try {
        return escapeControls(decoder.decode(bytes, { stream: provisional }));
    } catch {
        return escapeControls([...bytes].map((byte) => byte >= 128 ? escapedByte(byte) : String.fromCharCode(byte)).join(""));
    }
}

function linesOf(
    stream: TerminalFragmentData["stream"],
    start: number,
    bytes: number[],
    finished: boolean,
    dock: boolean,
): TerminalLine[] {
    const lines: TerminalLine[] = [];
    let lineStart = 0;
    for (let index = 0; index <= bytes.length; index++) {
        const final = index === bytes.length;
        if ((!final && bytes[index] !== 10) || (final && lineStart === index)) continue;

        const partial = (lineStart === 0 && start > 0) || (final && !finished);
        const slice = Uint8Array.from(bytes.slice(lineStart, index));
        const text = dock ? dockText(slice, final && !finished) : decode(slice, final && !finished);
        const byte = start + lineStart;
        lines.push({ key: stream + ":" + byte, stream, byte, text, partial });
        lineStart = index + 1;
    }
    return lines;
}

function dockText(bytes: Uint8Array, provisional: boolean): string {
    const text = Array.from(bytes, (byte) => String.fromCharCode(byte)).join("");
    const plain = text.replace(/\x1B\[[0-?]*[ -/]*[@-~]|\x1B\][^\x07]*\x07|[\x00-\x08\x0B-\x1F\x7F]/g, "");
    return [...decode(Uint8Array.from(plain, (character) => character.charCodeAt(0)), provisional)].slice(0, 500).join("");
}

/** The end of the first unbroken run of bytes of each stream; a fragment past a gap does not advance it. */
export function contiguousEnds(fragments: readonly TerminalFragmentData[]): Map<TerminalFragmentData["stream"], number> {
    const ends = new Map<TerminalFragmentData["stream"], number>();
    const sorted = [...fragments].sort((first, second) => first.startByte - second.startByte);
    const broken = new Set<TerminalFragmentData["stream"]>();
    for (const { stream, startByte, endByte } of sorted) {
        const end = ends.get(stream);
        if (end === undefined) {
            ends.set(stream, endByte);
        } else if (!broken.has(stream) && startByte <= end) {
            ends.set(stream, Math.max(end, endByte));
        } else {
            broken.add(stream);
        }
    }
    return ends;
}

export function terminalLines(
    fragments: readonly TerminalFragmentData[],
    finished: boolean,
    dock: boolean,
): TerminalLine[] {
    return streams.flatMap((stream) => {
        const sorted = fragments.filter((fragment) => fragment.stream === stream)
            .sort((first, second) => first.startByte - second.startByte);
        const lines: TerminalLine[] = [];
        let start = 0;
        let end = 0;
        let bytes: number[] = [];
        for (const fragment of sorted) {
            if (fragment.startByte > end) {
                lines.push(...linesOf(stream, start, bytes, false, dock));
                start = fragment.startByte;
                bytes = [];
            } else if (fragment.endByte <= end) {
                continue;
            }
            const raw = atob(fragment.bytesBase64).slice(Math.max(0, end - fragment.startByte));
            for (const byte of raw) bytes.push(byte.charCodeAt(0));
            end = fragment.endByte;
        }
        lines.push(...linesOf(stream, start, bytes, finished, dock));
        return lines;
    });
}
