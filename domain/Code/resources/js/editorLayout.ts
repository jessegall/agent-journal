/** The places a panel can stand in; bottom lies under the code only. */
export const PLACES = ["left", "right", "bottom"] as const;

export type PlaceName = (typeof PLACES)[number];

/** One place: its size in pixels, its panels in order, the one in front, and whether it is folded. */
export type PanelPlace = {
    /** None while nobody changed it: the width of the window gives it then. */
    size: number | null;
    panels: string[];
    front: string | null;
    isFolded: boolean;
};

/** Where every panel of the editor stands. */
export type EditorLayout = Record<PlaceName, PanelPlace>;

/** A panel of the editor, the place it starts in, and the narrowest window in which that place starts open. */
export type PanelStart = { key: string; place: PlaceName; foldedBelow?: number };

/** The least size of a place and of the code beside it. */
export const LEAST_SIZE = 140;

const WINDOW_WIDTHS = [1920, 1440, 0];

const FIRST_SIZES: Record<PlaceName, number[]> = {
    left: [264, 240, 220],
    right: [460, 420, 360],
    bottom: [240, 240, 240],
};

/** The size a place has until somebody changes it, which fits the width of the window. */
export function firstSizeOf(place: PlaceName, windowWidth: number): number {
    return FIRST_SIZES[place][WINDOW_WIDTHS.findIndex((least) => windowWidth >= least)];
}

/** Whether a panel starts folded in a window of this width. */
function startsFolded(starts: PanelStart[], windowWidth: number): boolean {
    return starts.some(({ foldedBelow }) => foldedBelow !== undefined && windowWidth < foldedBelow);
}

/** Every panel in the place it starts in. */
export function firstLayout(starts: PanelStart[], windowWidth = Number.POSITIVE_INFINITY): EditorLayout {
    const placeOf = (place: PlaceName): PanelPlace => {
        const here = starts.filter((start) => start.place === place);
        const panels = here.map(({ key }) => key);

        return { size: null, panels, front: panels[0] ?? null, isFolded: startsFolded(here, windowWidth) };
    };

    return { left: placeOf("left"), right: placeOf("right"), bottom: placeOf("bottom") };
}

/** The place the panel stands in. */
export function placeOfPanel(layout: EditorLayout, panel: string): PlaceName | undefined {
    return PLACES.find((place) => layout[place].panels.includes(panel));
}

/** Whether the panel can be seen. */
export function isPanelShown(layout: EditorLayout, panel: string): boolean {
    const place = placeOfPanel(layout, panel);

    return place !== undefined && layout[place].front === panel && !layout[place].isFolded;
}

/** The layout with the panel in front of its place, or with its place folded when it could be seen already. */
export function withPanelPressed(layout: EditorLayout, panel: string): EditorLayout {
    const place = placeOfPanel(layout, panel);

    if (place === undefined) return layout;

    return { ...layout, [place]: { ...layout[place], front: panel, isFolded: isPanelShown(layout, panel) } };
}

/** The layout with the place folded. */
export function withPlaceFolded(layout: EditorLayout, place: PlaceName): EditorLayout {
    return { ...layout, [place]: { ...layout[place], isFolded: true } };
}

/** The layout with another size for the place. */
export function withSize(layout: EditorLayout, place: PlaceName, size: number): EditorLayout {
    return { ...layout, [place]: { ...layout[place], size: Math.round(size) } };
}

/** The layout with the panel in another place, in front there, as a tab behind the panels it holds. */
export function withPanelMoved(layout: EditorLayout, panel: string, to: PlaceName): EditorLayout {
    const from = placeOfPanel(layout, panel);

    if (from === undefined || from === to) return layout;

    const left = layout[from].panels.filter((key) => key !== panel);
    const front = layout[from].front === panel ? (left[0] ?? null) : layout[from].front;

    return {
        ...layout,
        [from]: { ...layout[from], panels: left, front },
        [to]: { ...layout[to], panels: [...layout[to].panels, panel], front: panel, isFolded: false },
    };
}

/**
 * The layout as it was kept, for the panels there are now: one that is gone is left out and a new one stands where it
 * starts, in front there. None for anything that is no layout.
 */
export function layoutFrom(
    kept: unknown,
    starts: PanelStart[],
    windowWidth = Number.POSITIVE_INFINITY,
): EditorLayout | null {
    if (!isLayout(kept)) return null;

    const known = new Set(starts.map(({ key }) => key));
    const missing = starts.filter(({ key }) => placeOfPanel(kept, key) === undefined);

    const placeOf = (place: PlaceName): PanelPlace => {
        const added = missing.filter((start) => start.place === place);
        const panels = [...kept[place].panels.filter((key) => known.has(key)), ...added.map(({ key }) => key)];
        const front = added[0]?.key ?? panels.find((key) => key === kept[place].front) ?? panels[0] ?? null;
        const isFolded = added.length > 0 ? startsFolded(added, windowWidth) : kept[place].isFolded;

        return { ...kept[place], panels, front, isFolded };
    };

    return { left: placeOf("left"), right: placeOf("right"), bottom: placeOf("bottom") };
}

function isLayout(kept: unknown): kept is EditorLayout {
    const places = kept as Partial<EditorLayout> | null;

    return typeof kept === "object" && PLACES.every((place) => Array.isArray(places?.[place]?.panels));
}
