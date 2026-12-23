import { blockDrawing } from "@shared/blockDrawing";

/** The drawing of an agent's room: blocks on a floor. */

const UNIT = 7.6;
const ORIGIN = { x: 88, y: 52 };
const WALL_HEIGHT = 5.4;
const SHEETS = [0, 1, 2, 3];

const { point, face, block } = blockDrawing(UNIT, ORIGIN);

function line(from: string, to: string): string {
    return `M${from}L${to}`;
}

export const floor = block(0, 0, -0.55, 10, 10, 0.55);

/** The papers of the project, the lowest first. */
export const papers = SHEETS.map((sheet) =>
    block(1 + (sheet % 2) * 0.25, 4.6 - (sheet % 2) * 0.2, sheet * 0.62, 3, 4, 0.36),
);

export const words = [
    line(point(1.8, 5.4, 2.22), point(1.8, 7.6, 2.22)),
    line(point(2.6, 5.4, 2.22), point(2.6, 6.8, 2.22)),
].join("");

/** The blocks of the programs. */
export const programs = [
    block(3.6, 0.9, 0, 1.9, 1.9, 1.9),
    block(6.6, 0.9, 0, 1.9, 1.9, 1.9),
    block(5.1, 1, 1.9, 1.9, 1.9, 1.9),
];

export const walls = [
    face("wall", point(0, 0), point(10, 0), point(10, 0, WALL_HEIGHT), point(0, 0, WALL_HEIGHT)),
    face("wall-side", point(0, 0), point(0, 10), point(0, 10, WALL_HEIGHT), point(0, 0, WALL_HEIGHT)),
];

export const ribs = [2, 4, 6, 8]
    .flatMap((place) => [
        line(point(place, 0, 0.5), point(place, 0, WALL_HEIGHT - 0.5)),
        line(point(0, place, 0.5), point(0, place, WALL_HEIGHT - 0.5)),
    ])
    .join("");

export const backEdges = [
    line(point(0, 0), point(0, 0, WALL_HEIGHT)),
    line(point(0, 0, WALL_HEIGHT), point(10, 0, WALL_HEIGHT)),
    line(point(0, 0, WALL_HEIGHT), point(0, 10, WALL_HEIGHT)),
].join("");

export const frontEdges = [
    line(point(10, 0), point(10, 0, WALL_HEIGHT)),
    line(point(0, 10), point(0, 10, WALL_HEIGHT)),
    line(point(10, 10), point(10, 10, WALL_HEIGHT)),
    line(point(10, 0, WALL_HEIGHT), point(10, 10, WALL_HEIGHT)),
    line(point(0, 10, WALL_HEIGHT), point(10, 10, WALL_HEIGHT)),
].join("");

export const agentShadow = [point(5.4, 5.4), point(8.6, 5.4), point(8.6, 8.6), point(5.4, 8.6)].join(" ");

export const agentBlock = block(5.6, 5.6, 0.25, 2.7, 2.7, 2.7);
