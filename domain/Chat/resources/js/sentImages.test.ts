import { beforeEach, expect, it, vi } from "vitest";
import { keepPictures, pictureOf, sentPictureOf } from "./sentImages";

const picture = new File(["a"], "cat.png", { type: "image/png" });
const text = new File(["b"], "notes.txt", { type: "text/plain" });

beforeEach(() => {
    let made = 0;

    URL.createObjectURL = vi.fn(() => `blob:${++made}`);
});

it("shows a picture from the browser's own copy, the same each time, and no other file", () => {
    expect(pictureOf(picture)).toBe("blob:1");
    expect(pictureOf(picture)).toBe("blob:1");
    expect(pictureOf(text)).toBeNull();
});

it("keeps that copy on the stored message, by the place and the name of the file", () => {
    keepPictures(
        [picture, text],
        [
            { id: "stored-cat", name: "cat.png" },
            { id: "stored-notes", name: "notes.txt" },
        ],
    );
    keepPictures([picture], [{ id: "another", name: "dog.png" }]);

    expect(sentPictureOf("stored-cat")).toBe(pictureOf(picture));
    expect(sentPictureOf("stored-notes")).toBeNull();
    expect(sentPictureOf("another")).toBeNull();
});
