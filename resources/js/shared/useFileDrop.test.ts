// @vitest-environment happy-dom
import { describe, expect, it, vi } from "vitest";
import { useFileDrop } from "./useFileDrop";

function dragOf(files: File[], types = ["Files"]) {
    return { dataTransfer: { types, files, getData: () => "" }, preventDefault: vi.fn() } as unknown as DragEvent;
}

describe("useFileDrop", () => {
    it("tells that files hang above the element and takes them when they are dropped", () => {
        const add = vi.fn();
        const { isFileAbove, dropEvents } = useFileDrop(add);
        const drag = dragOf([new File(["a"], "a.txt")]);

        dropEvents.dragenter(drag);
        dropEvents.dragenter(drag);
        dropEvents.dragleave(drag);

        expect(isFileAbove.value).toBe(true);

        dropEvents.drop(drag);

        expect(isFileAbove.value).toBe(false);
        expect(add.mock.calls[0][0].map((file: File) => file.name)).toEqual(["a.txt"]);
        expect(drag.preventDefault).toHaveBeenCalled();
    });

    it("leaves anything else that is dragged alone", () => {
        const add = vi.fn();
        const { isFileAbove, dropEvents } = useFileDrop(add);
        const drag = dragOf([], ["text/plain"]);

        dropEvents.dragenter(drag);
        dropEvents.drop(drag);

        expect(isFileAbove.value).toBe(false);
        expect(add).not.toHaveBeenCalled();
        expect(drag.preventDefault).not.toHaveBeenCalled();
    });
});
