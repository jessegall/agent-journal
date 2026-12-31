import { expect, it } from "vitest";
import {
    firstLayout,
    firstSizeOf,
    isPanelShown,
    layoutFrom,
    withPanelMoved,
    withPanelPressed,
    withSize,
    type PanelStart,
} from "./editorLayout";

const STARTS: PanelStart[] = [
    { key: "files", place: "left" },
    { key: "chat", place: "right" },
];

it("opens a panel, folds its place at the next press and opens it again", () => {
    const start = firstLayout(STARTS);
    const folded = withPanelPressed(start, "files");

    expect(isPanelShown(start, "files")).toBe(true);
    expect(isPanelShown(folded, "files")).toBe(false);
    expect(isPanelShown(folded, "chat")).toBe(true);
    expect(isPanelShown(withPanelPressed(folded, "files"), "files")).toBe(true);
});

it("takes a moved panel as a tab in front of the others, and leaves its old place empty", () => {
    const moved = withPanelMoved(firstLayout(STARTS), "files", "right");

    expect(moved.right).toMatchObject({ panels: ["chat", "files"], front: "files", isFolded: false });
    expect(moved.left).toMatchObject({ panels: [], front: null });
    expect(isPanelShown(withPanelPressed(moved, "chat"), "chat")).toBe(true);
});

it("finds a kept layout again, without a panel that is gone and with one that is new", () => {
    const kept = withSize(withPanelMoved(firstLayout(STARTS), "chat", "left"), "left", 300.4);
    const read = layoutFrom(JSON.parse(JSON.stringify(kept)), [
        { key: "files", place: "left" },
        { key: "changes", place: "bottom" },
    ]);

    expect(read?.left).toEqual({ size: 300, panels: ["files"], front: "files", isFolded: false });
    expect(read?.bottom.panels).toEqual(["changes"]);
    expect(layoutFrom(null, STARTS)).toBeNull();
    expect(layoutFrom({ left: 3 }, STARTS)).toBeNull();
});

it("starts with sizes that fit the window", () => {
    expect([1280, 1440, 1920].map((width) => firstSizeOf("left", width))).toEqual([220, 240, 264]);
    expect([1280, 1440, 1920].map((width) => firstSizeOf("right", width))).toEqual([360, 420, 460]);
});

it("starts a panel folded in a window without room for it, also one that is new in a kept layout", () => {
    const starts: PanelStart[] = [STARTS[0]!, { key: "chat", place: "right", foldedBelow: 1000 }];
    const kept = JSON.parse(JSON.stringify(firstLayout([STARTS[0]!])));

    expect(isPanelShown(firstLayout(starts, 1100), "chat")).toBe(true);
    expect(isPanelShown(firstLayout(starts, 900), "chat")).toBe(false);
    expect(isPanelShown(firstLayout(starts, 900), "files")).toBe(true);
    expect(isPanelShown(layoutFrom(kept, starts, 1440)!, "chat")).toBe(true);
    expect(isPanelShown(layoutFrom(kept, starts, 900)!, "chat")).toBe(false);
});

it("opens a new panel in front of its place, and leaves a folded one folded", () => {
    const moved = withPanelPressed(withPanelMoved(firstLayout([STARTS[0]!]), "files", "right"), "files");
    const read = layoutFrom(JSON.parse(JSON.stringify(moved)), STARTS)!;
    const folded = withPanelPressed(read, "chat");

    expect(read.right).toMatchObject({ front: "chat", isFolded: false });
    expect(layoutFrom(JSON.parse(JSON.stringify(folded)), STARTS)!.right.isFolded).toBe(true);
});
