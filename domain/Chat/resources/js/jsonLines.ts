/**
 * One piece of a line of JSON and what it is, so each is coloured by its own syntax token; space and text that is
 * no JSON are plain.
 */
export type JsonPiece = { text: string; type: "key" | "string" | "number" | "literal" | "punctuation" | "plain" };

const PIECE = /("(?:\\.|[^"\\])*")(\s*:)?|(true|false|null)|(-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)|([{}[\],])|(\s+)/g;

function piecesOf(line: string): JsonPiece[] {
    const pieces: JsonPiece[] = [];
    let reached = 0;

    for (const match of line.matchAll(PIECE)) {
        if (match.index > reached) pieces.push({ text: line.slice(reached, match.index), type: "plain" });
        reached = match.index + match[0].length;

        const [, quoted, colon, literal, number, punctuation, space] = match;

        if (quoted !== undefined && colon !== undefined) {
            pieces.push({ text: quoted, type: "key" }, { text: colon, type: "punctuation" });
        } else if (quoted !== undefined) {
            pieces.push({ text: quoted, type: "string" });
        } else if (literal !== undefined) {
            pieces.push({ text: literal, type: "literal" });
        } else if (number !== undefined) {
            pieces.push({ text: number, type: "number" });
        } else if (punctuation !== undefined) {
            pieces.push({ text: punctuation, type: "punctuation" });
        } else {
            pieces.push({ text: space ?? "", type: "plain" });
        }
    }

    if (reached < line.length) pieces.push({ text: line.slice(reached), type: "plain" });

    return pieces;
}

/**
 * JSON text as lines indented two spaces, each of pieces to colour; text that is no JSON comes back as its own lines,
 * all plain.
 */
export function jsonLines(text: string): JsonPiece[][] {
    try {
        return JSON.stringify(JSON.parse(text), null, 2).split("\n").map(piecesOf);
    } catch {
        return text.split("\n").map((line) => [{ text: line, type: "plain" }]);
    }
}

/**
 * The text the lines show, as it is copied.
 */
export function textOfLines(lines: JsonPiece[][]): string {
    return lines.map((line) => line.map((piece) => piece.text).join("")).join("\n");
}
