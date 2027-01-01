import { expect, it } from "vitest";
import type { CodeAnswerData } from "@generated/types/code";
import { fileIconOf, foldersAbove, tabLabels, treeLines } from "./fileTree";

type Entry = [name: string, type: "folder" | "file" | "link", isPrivate?: boolean];

function folder(path: string, entries: Entry[], isCut = false): CodeAnswerData {
    const read = entries.map(([name, type, isPrivate = false]) => ({ name, type, isPrivate }));

    return { type: "folder", path, folder: { entries: read, isCut }, file: null, refusal: null } as CodeAnswerData;
}

const FOLDERS = new Map([
    [
        "",
        folder("", [
            ["web", "folder"],
            [".env", "file", true],
            ["a.md", "file"],
        ]),
    ],
    [
        "web",
        folder(
            "web",
            [
                ["src", "folder"],
                ["b.ts", "file"],
            ],
            true,
        ),
    ],
]);

function lines(...open: string[]) {
    return treeLines(
        "",
        (path) => open.includes(path),
        (path) => FOLDERS.get(path),
    );
}

it("shows only the folders that are open, each one step further in", () => {
    expect(lines().map(({ path }) => path)).toEqual(["web", ".env", "a.md"]);
    expect(lines("web").map(({ type, depth }) => [type, depth])).toEqual([
        ["folder", 0],
        ["folder", 1],
        ["file", 1],
        ["cut", 1],
        ["file", 0],
        ["file", 0],
    ]);
});

it("waits in an open folder that was not read yet, and says why one is not given", () => {
    const refused = { type: "folder", path: "", folder: null, file: null, refusal: "not_connected" } as CodeAnswerData;

    expect(lines("web", "web/src").find(({ path }) => path === "web/src")?.type).toBe("folder");
    expect(lines("web", "web/src").some(({ type }) => type === "loading")).toBe(true);
    expect(
        treeLines(
            "",
            () => false,
            () => refused,
        ),
    ).toMatchObject([{ type: "refused", refusal: "not_connected" }]);
});

it("finds the folders above a file and names two files of one name apart", () => {
    expect(foldersAbove("web/src/a.ts")).toEqual(["", "web", "web/src"]);
    expect(foldersAbove("a.ts")).toEqual([""]);
    expect([...tabLabels(["web/index.ts", "app/index.ts", "a.ts"]).values()]).toEqual([
        "web/index.ts",
        "app/index.ts",
        "a.ts",
    ]);
});

it("gives a file the icon of what it holds", () => {
    const names = ["a.ts", "a.test.ts", "ATest.php", "a.png", "README.md", "LICENSE", "run.sh", "Makefile"];

    expect(names.map(fileIconOf)).toEqual(["code", "flask", "flask", "image", "document", "document", "term", "file"]);
});
