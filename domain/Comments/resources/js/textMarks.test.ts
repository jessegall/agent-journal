// @vitest-environment happy-dom
import { beforeEach, describe, expect, it } from "vitest";
import { clearMarks, drawMarks, keysAt, marksOf, placeOfRange, readText, showOpened } from "./textMarks";

const HTML = "<p>Copy the <strong>database</strong> first.</p><p>Then the photos.</p>";
let root: HTMLElement;

function mark(key: string, words: string): { key: string; start: number; end: number } {
    const start = readText(root).text.indexOf(words);

    return { key, start, end: start + words.length };
}

describe("textMarks", () => {
    beforeEach(() => {
        root = document.createElement("div");
        root.innerHTML = HTML;
        document.body.replaceChildren(root);
    });

    it("reads the drawn text with a space between two blocks", () => {
        expect(readText(root).text).toBe("Copy the database first. Then the photos.");
    });

    it("marks words over several pieces and blocks, reaches them once with Tab and leaves the text as it was", () => {
        drawMarks(readText(root), [mark("a", "database first. Then")]);

        expect(marksOf(root, "a").map((piece) => piece.textContent)).toEqual(["database", " first.", "Then"]);
        expect(marksOf(root, "a").map((piece) => piece.tabIndex)).toEqual([0, -1, -1]);
        expect(root.textContent).toBe("Copy the database first.Then the photos.");

        clearMarks(root);

        expect(root.innerHTML).toBe(HTML);
    });

    it("keeps the pieces of text the page drew, so the page can change them later", () => {
        const drawn = root.querySelector("strong")!.firstChild as Text;

        drawMarks(readText(root), [mark("a", "data"), mark("b", "tab")]);
        clearMarks(root);

        expect(root.querySelector("strong")!.childNodes).toHaveLength(1);
        expect(root.querySelector("strong")!.firstChild).toBe(drawn);
        expect(drawn.data).toBe("database");
    });

    it("names the comment on the fewest words first where two overlap", () => {
        drawMarks(readText(root), [mark("long", "Then the photos"), mark("short", "photos")]);

        const overlap = marksOf(root, "short")[0];

        expect(overlap.classList.contains("twice-marked-words")).toBe(true);
        expect(keysAt(overlap)).toEqual(["short", "long"]);
    });

    it("shows which comment is open", () => {
        drawMarks(readText(root), [mark("a", "Copy"), mark("b", "photos")]);
        showOpened(root, "b");

        expect(marksOf(root, "a")[0].classList.contains("opened-words")).toBe(false);
        expect(marksOf(root, "b")[0].classList.contains("opened-words")).toBe(true);
    });

    it("finds the place of a choice of words", () => {
        const range = document.createRange();

        range.setStart(root.querySelector("strong")!.firstChild!, 4);
        range.setEnd(root.querySelectorAll("p")[1].firstChild!, 4);

        const plain = readText(root);
        const place = placeOfRange(plain, range)!;

        expect(plain.text.slice(place.start, place.end)).toBe("base first. Then");
    });
});
