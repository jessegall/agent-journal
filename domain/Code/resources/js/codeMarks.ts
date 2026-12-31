import { findQuote, PlainText, quoteBetween, type QuotedWords } from "@shared/quotedWords";

/** The first and last line of a mark, both counted from 1. */
export type MarkedLines = { firstLine: number; lastLine: number };

/** A file as one line of plain text, where every place knows the number of its line. */
export function plainOfFile(text: string): PlainText<number> {
    const plain = new PlainText<number>();

    for (const [index, line] of text.split("\n").entries()) {
        plain.add(line, () => index + 1);
        plain.endBlock();
    }

    return plain;
}

/** The words that find these lines again, as a comment on a document keeps them; none for blank lines. */
export function quoteOfLines(plain: PlainText<number>, { firstLine, lastLine }: MarkedLines): QuotedWords | null {
    const from = plain.places.findIndex((line) => line >= firstLine);
    const to = plain.places.findLastIndex((line) => line <= lastLine);

    return from === -1 || to < from ? null : quoteBetween(plain.text, from, to + 1);
}

/** Where the quoted lines stand in the file now; none when their words are gone. */
export function linesOfQuote(plain: PlainText<number>, quoted: QuotedWords): MarkedLines | null {
    const place = findQuote(plain.text, quoted);

    return place === null ? null : { firstLine: plain.places[place.start], lastLine: plain.places[place.end - 1] };
}
