import { RangeSet, type EditorState, type Extension } from "@codemirror/state";
import { Decoration, EditorView, GutterMarker, gutterLineClass, type DecorationSet } from "@codemirror/view";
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

/** The look of each line of a whole file, by its number: its tint and dot in the text, and its tone at the number. */
export function fileLooks(looks: Looks): Extension {
    return [
        EditorView.decorations.compute(["doc"], (state) => linesOf(state, looks)),
        gutterLineClass.compute(["doc"], (state) => numbersOf(state, looks)),
    ];
}

function linesOf(state: EditorState, looks: Looks): DecorationSet {
    const lines = shownLooks(state, looks).map(([number, look]) => {
        const attributes = {
            ...(look.tone === undefined ? {} : { "data-tone": look.tone }),
            ...(look.dot === undefined ? {} : { "data-line-dot": look.dot }),
        };

        return Decoration.line({ attributes }).range(state.doc.line(number).from);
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
