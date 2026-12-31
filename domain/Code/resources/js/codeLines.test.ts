// @vitest-environment happy-dom
import { describe, expect, it, vi } from "vitest";

vi.mock("@inertiajs/vue3", () => ({ router: {}, usePage: () => ({}) }));
vi.mock("@shared/translate", () => ({
    translate: (key: string, values: Record<string, string>) =>
        `${values.path} ${key.endsWith("one") ? values.first : `${values.first}-${values.last}`}`,
}));

const { linesInAddress, linesOf, quotedLines } = await import("./codeLines");

const TEXT = "one\ntwo\nthree\nfour\n";

describe("lines of code", () => {
    it("takes every line the choice touches, whole, and not the one it only ends before", () => {
        expect(linesOf("a.ts", TEXT, 2, 3, "wo\nthr")).toEqual({
            path: "a.ts",
            firstLine: 2,
            lastLine: 3,
            code: "two\nthree",
        });
        expect(linesOf("a.ts", TEXT, 2, 3, "two\n").code).toBe("two");
    });

    it("writes them under plain words, with the editor in the opening of the quote, so backticks end nothing", () => {
        const lines = { path: "web/a b.ts", firstLine: 2, lastLine: 3, code: "```\nx" };
        const written = quotedLines("http://journal.test/projects/abc/code", lines);

        expect(written).toBe(
            "web/a b.ts 2-3\n\n````ts lines=2-3 project=abc file=web/a%20b.ts\n```\nx\n````",
        );
        expect(quotedLines("/chats/c/code?folder=project", { ...lines, lastLine: 2 }, true)).toContain(
            "web/a b.ts 2\n\n````ts lines=2 chat=c folder=project file=",
        );
        expect(quotedLines("/c", { ...lines, path: "Makefile", code: "x" })).toContain("```text lines=2-3 ");
    });

    it("reads the lines an address names", () => {
        expect(linesInAddress("/c/a.ts#L30-35")).toEqual({ firstLine: 30, lastLine: 35 });
        expect(linesInAddress("/c/a.ts#L4")).toEqual({ firstLine: 4, lastLine: 4 });
        expect(linesInAddress("/c/a.ts")).toBeNull();
    });
});
