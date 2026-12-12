/** The size of an area or of what is drawn in it, in pixels. */
export type Size = { width: number; height: number };

/** A place in an area, in pixels from its top left. */
export type Point = { x: number; y: number };

/** How a drawing is seen in its area: where its top left stands, and how large it is drawn. */
export type DrawingView = Point & { scale: number };

const SMALLEST = 0.2;
const LARGEST = 2;
/** The smallest a drawing is first shown, so that its words can still be read. */
const SMALLEST_READABLE = 0.75;
const MARGIN = 24;

function limited(scale: number, smallest: number, largest: number): number {
    return Math.min(largest, Math.max(smallest, scale));
}

/** The drawing at this scale in the middle of the area, or from its top when it is higher. */
function centred(area: Size, drawing: Size, scale: number): DrawingView {
    const spareHeight = area.height - drawing.height * scale;

    return { scale, x: (area.width - drawing.width * scale) / 2, y: Math.max(MARGIN, spareHeight / 2) };
}

/** The whole drawing in the area, never larger than it is. */
export function fitDrawing(area: Size, drawing: Size): DrawingView {
    const across = (area.width - MARGIN * 2) / drawing.width;
    const down = (area.height - MARGIN * 2) / drawing.height;

    return centred(area, drawing, limited(Math.min(across, down), SMALLEST, 1));
}

/** The drawing as it is first shown: whole when its words stay readable, else from its top. */
export function showDrawing(area: Size, drawing: Size): DrawingView {
    const { scale } = fitDrawing(area, drawing);

    return centred(area, drawing, Math.max(scale, SMALLEST_READABLE));
}

/** The drawing larger or smaller by the factor, with what is under the point staying there. */
export function zoomDrawing(view: DrawingView, factor: number, point: Point): DrawingView {
    const scale = limited(view.scale * factor, SMALLEST, LARGEST);
    const change = scale / view.scale;

    return { scale, x: point.x - (point.x - view.x) * change, y: point.y - (point.y - view.y) * change };
}

/** The drawing moved by this many pixels. */
export function moveDrawing(view: DrawingView, across: number, down: number): DrawingView {
    return { ...view, x: view.x + across, y: view.y + down };
}
