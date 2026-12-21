/** Blocks seen from above at an angle, as the points of an SVG. */

export type Face = { points: string; look: string };

type Place = { x: number; y: number };

export type BlockDrawing = {
    at: (x: number, y: number, z?: number) => Place;
    point: (x: number, y: number, z?: number) => string;
    face: (look: string, ...points: string[]) => Face;
    block: (x: number, y: number, z: number, width: number, depth: number, height: number) => Face[];
};

/** Draws in units of the given size from the corner that is furthest away. */
export function blockDrawing(unit: number, origin: Place): BlockDrawing {
    function at(x: number, y: number, z = 0): Place {
        return { x: origin.x + (x - y) * 0.866 * unit, y: origin.y + (x + y) * 0.5 * unit - z * unit };
    }

    function point(x: number, y: number, z = 0): string {
        const place = at(x, y, z);

        return `${place.x.toFixed(1)},${place.y.toFixed(1)}`;
    }

    function face(look: string, ...points: string[]): Face {
        return { points: points.join(" "), look };
    }

    /** The three sides of a block that show, from its nearest corner on. */
    function block(x: number, y: number, z: number, width: number, depth: number, height: number): Face[] {
        const [endX, endY, top] = [x + width, y + depth, z + height];

        return [
            face("left", point(x, endY, z), point(endX, endY, z), point(endX, endY, top), point(x, endY, top)),
            face("right", point(endX, y, z), point(endX, endY, z), point(endX, endY, top), point(endX, y, top)),
            face("top", point(x, y, top), point(endX, y, top), point(endX, endY, top), point(x, endY, top)),
        ];
    }

    return { at, point, face, block };
}
