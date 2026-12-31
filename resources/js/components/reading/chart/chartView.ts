import { reactive } from "vue";

/** What the reader of a chart chose: the place that is read, the hidden names and whether the table shows. */
export type ChartView = {
    hovered: number | null;
    held: number | null;
    isFocused: boolean;
    emphasized: number | null;
    hidden: number[];
    isTable: boolean;
};

export function newChartView(): ChartView {
    return reactive({ hovered: null, held: null, isFocused: false, emphasized: null, hidden: [], isTable: false });
}

/** The place the pointer is over, else the one a tap or the keys chose; none at rest. */
export function pointedAt({ hovered, held }: ChartView): number | null {
    return hovered ?? held;
}

export function toggleName(view: ChartView, series: number): void {
    view.hidden = view.hidden.includes(series) ? view.hidden.filter((one) => one !== series) : [...view.hidden, series];
}

/** Moves the place that is read by an arrow key, Home or End; false for any other key. */
export function readByKey(view: ChartView, key: string, places: number, from: number): boolean {
    const wanted = {
        ArrowLeft: from - 1,
        ArrowUp: from - 1,
        ArrowRight: from + 1,
        ArrowDown: from + 1,
        Home: 0,
        End: places - 1,
    }[key];

    if (wanted === undefined) return false;

    view.hovered = null;
    view.held = Math.min(places - 1, Math.max(0, wanted));

    return true;
}
