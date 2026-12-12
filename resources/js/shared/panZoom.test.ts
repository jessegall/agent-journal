import { expect, it } from "vitest";
import { fitDrawing, moveDrawing, showDrawing, zoomDrawing } from "@shared/panZoom";

it("shows a small drawing at its own size in the middle", () => {
    expect(showDrawing({ width: 600, height: 400 }, { width: 400, height: 200 })).toEqual({ scale: 1, x: 100, y: 100 });
});

it("shows a large drawing readable, centred and from its top", () => {
    const view = showDrawing({ width: 600, height: 400 }, { width: 400, height: 4000 });

    expect(view).toEqual({ scale: 0.75, x: 150, y: 24 });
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
