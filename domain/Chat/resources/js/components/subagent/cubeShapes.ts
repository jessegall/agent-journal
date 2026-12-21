import { blockDrawing } from "@shared/blockDrawing";

/** The cube of a subagent on its plate. */

const FLOOR = 8;
const SIDE = 3.7;
const LIFT = 0.2;
const UNIT = 6.4;
const MARK_SIZE = 16;
const START = (FLOOR - SIDE) / 2;
const END = START + SIDE;

const { at, point, block } = blockDrawing(UNIT, { x: 60, y: 26 });

export const plate = block(0, 0, -0.5, FLOOR, FLOOR, 0.5);

export const cube = block(START, START, LIFT, SIDE, SIDE, SIDE);

export const shadow = [
    point(START - 0.3, START - 0.3),
    point(END + 0.3, START - 0.3),
    point(END + 0.3, END + 0.3),
    point(START - 0.3, END + 0.3),
].join(" ");

/** The middle of the plate, where the light is. */
export const middle = at(FLOOR / 2, FLOOR / 2);

/** Puts a mark of 16 by 16 on the left side of the cube, as that side is seen. */
export const markOnSide = (() => {
    const scale = (SIDE * UNIT * 0.76) / MARK_SIZE;
    const corner = at(START + SIDE * 0.12, END, LIFT + SIDE * 0.88);
    const numbers = [0.866 * scale, 0.5 * scale, 0, scale, corner.x, corner.y].map((number) => number.toFixed(3));

    return `matrix(${numbers.join(",")})`;
})();
