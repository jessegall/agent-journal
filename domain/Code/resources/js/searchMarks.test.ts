import { expect, it } from "vitest";
import { fileParts, filesAmong, typedAndLine } from "./searchMarks";

it("marks the typed letters in the name and in the folder apart", () => {
    const { name, folder } = fileParts({ path: "src/Billing/Invoice.php", marks: [0, 12, 13] });

    expect(name).toEqual([
        { text: "In", isFound: true },
        { text: "voice.php", isFound: false },
    ]);
    expect(folder).toEqual([
        { text: "s", isFound: true },
        { text: "rc/Billing", isFound: false },
    ]);
});

it("finds the known files by letters in order, a name before a folder", () => {
    const paths = ["read/me.txt", "src/ReadProjectFiles.php", "src/other.ts"];

    expect(filesAmong(paths, "rdpr").map(({ path }) => path)).toEqual(["src/ReadProjectFiles.php"]);
    expect(filesAmong(paths, "read").map(({ path }) => path)).toEqual(["src/ReadProjectFiles.php", "read/me.txt"]);
    expect(filesAmong(paths, "zz")).toEqual([]);
    expect(filesAmong(paths, "")).toEqual([]);
});

it("takes the line off what was typed", () => {
    expect(typedAndLine("Invoice.php:42:7")).toEqual({ query: "Invoice.php", line: 42 });
    expect(typedAndLine(":42")).toEqual({ query: "", line: 42 });
    expect(typedAndLine(":")).toEqual({ query: "", line: null });
    expect(typedAndLine("Invoice:0")).toEqual({ query: "Invoice:0", line: null });
});
