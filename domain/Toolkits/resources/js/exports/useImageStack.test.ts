import { beforeEach, describe, expect, it } from "vitest";
import { useImageStack, useLastImage, useUnsavedImages } from "./useImageStack";
import type { ImageBlockData } from "@/generated/types/toolkits";

function block(key: string, version = 1): ImageBlockData {
    return {
        key,
        version,
        name: key,
        href: "",
        commands: [],
        note: "",
        isClashing: false,
        isBusy: false,
    };
}

describe("useImageStack", () => {
    const stack = useImageStack();

    const unsaved = useUnsavedImages();

    beforeEach(() => {
        stack.close();
        unsaved.forget();
        stack.open("reviewer", [block("python"), block("search")]);
    });

    it("is changed by adding and taking out, and not by the order", () => {
        stack.move("search", 0);

        expect(stack.pins.value).toEqual(["search@1", "python@1"]);
        expect(stack.isChanged.value).toBe(false);

        stack.add(block("data"));

        expect(stack.isChanged.value).toBe(true);
        expect(stack.isAdded("data")).toBe(true);
        expect(stack.isAdded("python")).toBe(false);
    });

    it("moves a toolkit to before another, and to the end", () => {
        stack.add(block("data"), 2);
        stack.move("python", 2);

        expect(stack.pins.value).toEqual(["search@1", "python@1", "data@1"]);

        stack.move("search", 3);

        expect(stack.pins.value).toEqual(["python@1", "data@1", "search@1"]);
    });

    it("remembers what was taken out until it is put back", () => {
        stack.remove("python");

        expect(stack.takenOut.value.map((held) => held.key)).toEqual(["python"]);

        stack.reset();

        expect(stack.takenOut.value).toEqual([]);
        expect(stack.isChanged.value).toBe(false);
    });

    it("keeps changes when the same image is read again, and leaves another one as it was saved", () => {
        stack.remove("python");
        stack.open("reviewer", [block("python"), block("search")]);

        expect(stack.pins.value).toEqual(["search@1"]);

        stack.open("writer", [block("python")]);

        expect(stack.pins.value).toEqual(["python@1"]);
    });

    it("keeps the changes of an image while another page is open, and says that it has them", () => {
        stack.remove("python");
        stack.close();

        expect(unsaved.isUnsaved("reviewer")).toBe(true);
        expect(unsaved.hasUnsaved()).toBe(true);

        stack.open("reviewer", [block("python"), block("search")]);

        expect(stack.pins.value).toEqual(["search@1"]);
    });

    it("puts a toolkit dropped on a closed image on it once that opens", () => {
        stack.close();
        stack.addOnOpen("writer", block("data"));
        stack.open("writer", [block("python")]);

        expect(stack.pins.value).toEqual(["data@1", "python@1"]);
    });

    it("counts a newer version as a change", () => {
        stack.renew("python", 2);

        expect(stack.isChanged.value).toBe(true);
        expect(stack.takenOut.value).toEqual([]);
    });

    it("remembers the image that was open last with what is on it, until all images show again", () => {
        const last = useLastImage();

        stack.remove("python");
        stack.close();

        expect(last.lastId.value).toBe("reviewer");
        expect(last.holds("reviewer", "python")).toBe(false);
        expect(last.holds("reviewer", "search")).toBe(true);
        expect(last.holds("writer", "search")).toBeUndefined();

        last.forget();

        expect(last.lastId.value).toBeNull();
    });
});
