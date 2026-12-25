import { isDifferentSite } from "@shared/externalSite";

/** Some words of a text, with the address of the record they name. */
export type TextPiece = { text: string; href?: string };

const WRITTEN_LINK = /(\[[^[\]\n]+\]\(https?:\/\/[^\s()]+\))/;
const LINK_PATTERN = /^\[(.+)\]\((.+)\)$/;

/**
 * A plain text in pieces, with the records it names as links, as the server writes them: [words](address). Anything else
 * that looks like a link stays the words it is.
 */
export function linkedPieces(text: string): TextPiece[] {
    return text
        .split(WRITTEN_LINK)
        .filter((piece) => piece !== "")
        .map(pieceOf);
}

/** The words of such a text alone, for a place that cannot hold a link. */
export function wordsOfLinked(text: string): string {
    return linkedPieces(text)
        .map((piece) => piece.text)
        .join("");
}

function pieceOf(written: string): TextPiece {
    const [, text, href] = LINK_PATTERN.exec(written) ?? [];

    return href === undefined || isDifferentSite(href) ? { text: written } : { text, href };
}
