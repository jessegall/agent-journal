import { expect, it } from "vitest";
import { transferredFiles } from "./transferredFiles";

const picture = new File(["a"], "a.png", { type: "image/png" });

function transferOf(files: File[], texts: Record<string, string> = {}): DataTransfer {
    return { files, getData: (type: string) => texts[type] ?? "" } as unknown as DataTransfer;
}

it("gives a screenshot, and a file copied in Finder that comes with its name", () => {
    expect(transferredFiles(transferOf([picture]))).toEqual([picture]);
    expect(transferredFiles(transferOf([picture], { "text/plain": "a.png" }))).toEqual([picture]);
});

it("gives a picture copied from a page", () => {
    expect(transferredFiles(transferOf([picture], { "text/html": "<img>" }))).toEqual([picture]);
});

it("gives nothing for words, also when they come with a picture of themselves", () => {
    expect(transferredFiles(transferOf([], { "text/plain": "Hello" }))).toEqual([]);
    expect(transferredFiles(transferOf([picture], { "text/plain": "A 1", "text/html": "<table>" }))).toEqual([]);
    expect(transferredFiles(null)).toEqual([]);
});
