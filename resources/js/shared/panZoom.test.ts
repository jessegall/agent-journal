import { expect, it } from "vitest";
import {
    fitDrawing,
    gridStep,
    keepInView,
    moveDrawing,
    showDrawing,
    showDrawingFromLeft,
    zoomDrawing,
} from "@shared/panZoom";

it("shows a small drawing at its own size in the middle", () => {
    expect(showDrawing({ width: 600, height: 400 }, { width: 400, height: 200 })).toEqual({ scale: 1, x: 100, y: 100 });
});

it("shows a large drawing readable, centred and from its top", () => {
    const view = showDrawing({ width: 600, height: 400 }, { width: 400, height: 4000 });

    expect(view).toEqual({ scale: 0.75, x: 150, y: 24 });
});

it("starts a drawing that is too wide at its left, and centres one that fits", () => {
    const area = { width: 600, height: 400 };

    expect(showDrawingFromLeft(area, { width: 4000, height: 200 })).toEqual({ scale: 0.75, x: 24, y: 125 });
    expect(showDrawingFromLeft(area, { width: 400, height: 200 })).toEqual({ scale: 1, x: 100, y: 100 });
});

it("fits a large drawing whole", () => {
    const area = { width: 600, height: 448 };
    const view = fitDrawing(area, { width: 400, height: 800 });

    expect(view).toEqual({ scale: 0.5, x: 200, y: 24 });
});

it("zooms around a point and stays within its limits", () => {
    const view = { scale: 1, x: 0, y: 0 };

    expect(zoomDrawing(view, 2, { x: 100, y: 50 })).toEqual({ scale: 2, x: -100, y: -50 });
    expect(zoomDrawing(view, 100, { x: 0, y: 0 }).scale).toBe(2);
    expect(zoomDrawing(view, 0.001, { x: 0, y: 0 }).scale).toBe(0.2);
});

it("moves the drawing", () => {
    expect(moveDrawing({ scale: 1, x: 10, y: 10 }, 5, -5)).toEqual({ scale: 1, x: 15, y: 5 });
});

it("keeps a drawing that fits in view whole", () => {
    const area = { width: 600, height: 400 };
    const drawing = { width: 400, height: 200 };

    expect(keepInView({ scale: 1, x: 900, y: -300 }, area, drawing)).toEqual({ scale: 1, x: 176, y: 24 });
    expect(keepInView({ scale: 1, x: 60, y: 90 }, area, drawing)).toEqual({ scale: 1, x: 60, y: 90 });
});

it("moves a drawing larger than its area no further than its ends", () => {
    const area = { width: 600, height: 400 };
    const drawing = { width: 400, height: 1000 };

    expect(keepInView({ scale: 2, x: 500, y: 500 }, area, drawing)).toEqual({ scale: 2, x: 24, y: 24 });
    expect(keepInView({ scale: 2, x: -900, y: -9000 }, area, drawing)).toEqual({ scale: 2, x: -224, y: -1624 });
});

it("puts a drawing as wide as its area in the middle", () => {
    const view = keepInView({ scale: 1, x: 80, y: 0 }, { width: 600, height: 400 }, { width: 580, height: 400 });

    expect(view).toEqual({ scale: 1, x: 10, y: 0 });
});

it("draws a grid that grows along, and never too close", () => {
    expect(gridStep(1)).toBe(24);
    expect(gridStep(2)).toBe(48);
    expect(gridStep(0.25)).toBe(24);
});
