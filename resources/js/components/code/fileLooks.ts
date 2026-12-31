import { RangeSet, type EditorState, type Extension } from "@codemirror/state";
import {
    Decoration,
    EditorView,
    GutterMarker,
    gutterLineClass,
    lineNumberMarkers,
    WidgetType,
    type DecorationSet,
} from "@codemirror/view";
import type { LineLook } from "./lineLook";

type Looks = ReadonlyMap<number, LineLook>;

class NumberTone extends GutterMarker {
    constructor(readonly elementClass: string) {
        super();
    }

    eq(other: NumberTone): boolean {
        return other.elementClass === this.elementClass;
    }
}

class LineCount extends WidgetType {
    constructor(
        readonly line: number,
        readonly count: NonNullable<LineLook["count"]>,
    ) {
        super();
    }

    eq(other: LineCount): boolean {
        return (
            other.line === this.line && other.count.number === this.count.number && other.count.line === this.count.line
        );
    }

    toDOM(): HTMLElement {
        return countButton(this.line, this.count);
    }
}

/** A count that takes the place of the line's number, where the end of the line has no room. */
class NumberCount extends GutterMarker {
    constructor(
        readonly line: number,
        readonly count: NonNullable<LineLook["count"]>,
    ) {
        super();
    }

    eq(other: NumberCount): boolean {
        return (
            other.line === this.line && other.count.number === this.count.number && other.count.line === this.count.line
        );
    }

    toDOM(): HTMLElement {
        return countButton(this.line, this.count);
    }
}

function countButton(line: number, count: NonNullable<LineLook["count"]>): HTMLElement {
    const button = document.createElement("button");

    button.type = "button";
    button.className = "code-count";
    button.textContent = String(count.number);
    button.setAttribute("aria-label", count.label);
    button.dataset.lineCount = String(count.line ?? line);

    return button;
}

/**
 * The look of each line of a whole file, by its number: its tint and dot in the text, its tone at the number, and its
 * count at the end of the line or in place of the number.
 */
export function fileLooks(looks: Looks, countsAtNumbers = false): Extension {
    return [
        EditorView.decorations.compute(["doc"], (state) => linesOf(state, looks, countsAtNumbers)),
        gutterLineClass.compute(["doc"], (state) => numbersOf(state, looks)),
        countsAtNumbers ? lineNumberMarkers.compute(["doc"], (state) => countsOf(state, looks)) : [],
    ];
}

function countsOf(state: EditorState, looks: Looks): RangeSet<GutterMarker> {
    const counts = shownLooks(state, looks).flatMap(([number, { count }]) =>
        count === undefined ? [] : [new NumberCount(number, count).range(state.doc.line(number).from)],
    );

    return RangeSet.of(counts, true);
}

function linesOf(state: EditorState, looks: Looks, countsAtNumbers: boolean): DecorationSet {
    const lines = shownLooks(state, looks).flatMap(([number, look]) => {
        const attributes = {
            ...(look.tone === undefined ? {} : { "data-tone": look.tone }),
            ...(look.dot === undefined ? {} : { "data-line-dot": look.dot }),
        };

        const { from, to } = state.doc.line(number);
        const tinted = Decoration.line({ attributes }).range(from);

        if (look.count === undefined || countsAtNumbers) return [tinted];

        const widget = Decoration.widget({ widget: new LineCount(number, look.count), side: 1 });

        return [tinted, widget.range(to)];
    });

    return Decoration.set(lines, true);
}

function numbersOf(state: EditorState, looks: Looks): RangeSet<GutterMarker> {
    const numbers = shownLooks(state, looks)
        .filter(([, look]) => look.tone !== undefined)
        .map(([number, look]) => new NumberTone(`code-number-${look.tone}`).range(state.doc.line(number).from));

    return RangeSet.of(numbers, true);
}

function shownLooks(state: EditorState, looks: Looks): [number, LineLook][] {
    return [...looks].filter(([number]) => number >= 1 && number <= state.doc.lines);
}
