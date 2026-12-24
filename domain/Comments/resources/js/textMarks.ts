import { PlainText, type WordsPlace } from "@shared/quotedWords";
import { translate } from "@shared/translate";

/** A letter of a drawn text: the piece of the page it stands in and its place there. */
export type LetterPlace = { node: Text; offset: number };

/** Words to mark in a text, by the key of the comment about them. */
export type TextMark = WordsPlace & { key: string };

/** The part of one piece of text that a mark covers. */
type CoveredPart = { mark: TextMark; from: number; to: number };

const MARKED = "[data-comment-keys]";
/** The text each piece was cut from to mark a part of it. */
const wholeOf = new WeakMap<Text, Text>();

const BLOCK = "p, li, h1, h2, h3, h4, h5, h6, pre, td, th, blockquote, dt, dd";

/** The drawn text on one line, each letter with its place on the page. Buttons in it are no part of the text. */
export function readText(root: HTMLElement): PlainText<LetterPlace> {
    const plain = new PlainText<LetterPlace>();
    let block: Element | null = null;

    for (const node of textNodesOf(root)) {
        const nodeBlock = node.parentElement?.closest(BLOCK) ?? null;

        if (nodeBlock !== block) plain.endBlock();

        block = nodeBlock;
        plain.add(node.data, (offset) => ({ node, offset }));
    }

    return plain;
}

function textNodesOf(root: HTMLElement): Text[] {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, (node) =>
        node.parentElement?.closest("button") ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT,
    );
    const nodes: Text[] = [];

    while (walker.nextNode()) nodes.push(walker.currentNode as Text);

    return nodes;
}

/** Where a selection stands in the text; none when it holds no letter of it. */
export function placeOfRange(plain: PlainText<LetterPlace>, range: Range): WordsPlace | null {
    const isInside = ({ node, offset }: LetterPlace): boolean =>
        range.intersectsNode(node) &&
        (node !== range.startContainer || offset >= range.startOffset) &&
        (node !== range.endContainer || offset < range.endOffset);
    const start = plain.places.findIndex(isInside);

    return start === -1 ? null : { start, end: plain.places.findLastIndex(isInside) + 1 };
}

/**
 * Draws the marks over the text, without a change of its words. A piece that several marks cover names them all, the
 * shortest first, and only the first piece of each mark is reached with Tab.
 */
export function drawMarks(plain: PlainText<LetterPlace>, marks: TextMark[]): void {
    const reached = new Set<string>();

    for (const [node, parts] of partsByNode(plain, marks)) {
        if (node.data.trim() !== "") drawParts(node, parts, reached);
    }
}

/** Takes every mark out of the text, so it is as it was drawn. */
export function clearMarks(root: HTMLElement): void {
    for (const mark of root.querySelectorAll(MARKED)) mark.replaceWith(...mark.childNodes);

    for (const node of textNodesOf(root).reverse()) joinToWhole(node);
}

/** Puts a piece that was cut from a text back at its end, so the text is the same one the page drew. */
function joinToWhole(node: Text): void {
    const whole = wholeOf.get(node);
    const before = node.previousSibling;
    const isNextPiece = before instanceof Text && (before === whole || wholeOf.get(before) === whole);

    if (whole === undefined || !isNextPiece) return;

    before.data += node.data;
    node.remove();
}

/** Shows which comment is open by a stronger mark on its words. */
export function showOpened(root: HTMLElement, key: string | null): void {
    for (const mark of root.querySelectorAll(MARKED)) {
        mark.classList.toggle("opened-words", key !== null && keysOf(mark).includes(key));
    }
}

/** The pieces of the text that are marked for the comment. */
export function marksOf(root: HTMLElement, key: string): HTMLElement[] {
    return [...root.querySelectorAll<HTMLElement>(MARKED)].filter((mark) => keysOf(mark).includes(key));
}

/** The comments on the marked words an event landed on, the one on the fewest words first. */
export function keysAt(target: EventTarget | null): string[] {
    const mark = target instanceof Element ? target.closest(MARKED) : null;

    return mark === null ? [] : keysOf(mark);
}

function keysOf(mark: Element): string[] {
    return (mark as HTMLElement).dataset.commentKeys?.split(" ") ?? [];
}

function partsByNode(plain: PlainText<LetterPlace>, marks: TextMark[]): Map<Text, CoveredPart[]> {
    const parts = new Map<Text, CoveredPart[]>();

    for (const mark of [...marks].sort((one, other) => lengthOf(one) - lengthOf(other))) {
        for (const { node, offset } of plain.places.slice(mark.start, mark.end)) {
            const covered = parts.get(node) ?? [];
            const part = covered.find((candidate) => candidate.mark === mark);

            if (part === undefined) covered.push({ mark, from: offset, to: offset + 1 });
            else part.to = offset + 1;

            parts.set(node, covered);
        }
    }

    return new Map([...parts].sort(([one], [other]) => (isBefore(one, other) ? -1 : 1)));
}

function isBefore(one: Text, other: Text): boolean {
    return (one.compareDocumentPosition(other) & Node.DOCUMENT_POSITION_FOLLOWING) !== 0;
}

function lengthOf(place: WordsPlace): number {
    return place.end - place.start;
}

/** Marks the parts of one piece of text, cut wherever a mark starts or ends, from its end so the places stay right. */
function drawParts(node: Text, parts: CoveredPart[], reached: Set<string>): void {
    const cuts = [...new Set(parts.flatMap(({ from, to }) => [from, to]))].sort((one, other) => one - other);
    const drawn: HTMLElement[] = [];

    for (let index = cuts.length - 2; index >= 0; index--) {
        const [from, to] = [cuts[index], cuts[index + 1]];
        const keys = parts.filter((part) => part.from <= from && part.to >= to).map(({ mark }) => mark.key);

        if (keys.length === 0) continue;
        if (to < node.length) cut(node, to);

        const words = from > 0 ? cut(node, from) : node;
        const mark = markFor(keys);

        words.replaceWith(mark);
        mark.append(words);
        drawn.unshift(mark);
    }

    for (const mark of drawn) reachOnce(mark, reached);
}

/** Cuts a text at the place, and keeps of what follows from which text it came. */
function cut(node: Text, at: number): Text {
    const piece = node.splitText(at);

    wholeOf.set(piece, node);

    return piece;
}

function markFor(keys: string[]): HTMLElement {
    const mark = document.createElement("span");

    mark.className = keys.length > 1 ? "marked-words twice-marked-words" : "marked-words";
    mark.dataset.commentKeys = keys.join(" ");
    mark.setAttribute("role", "button");
    mark.setAttribute("aria-haspopup", "dialog");
    mark.title =
        keys.length > 1
            ? translate("comments.frontend.text.count", { count: keys.length })
            : translate("comments.frontend.text.open");

    return mark;
}

function reachOnce(mark: HTMLElement, reached: Set<string>): void {
    const keys = keysOf(mark);

    mark.tabIndex = keys.some((key) => !reached.has(key)) ? 0 : -1;
    keys.forEach((key) => reached.add(key));
}
