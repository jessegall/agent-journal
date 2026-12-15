import { describe, expect, it } from "vitest";
import { DuplicatePageName, pageTable } from "./pageTable";

describe("pageTable", () => {
    it("names each page by its path under its pages folder and leaves partials out", () => {
        const table = pageTable({
            "./pages/ledger/Index.vue": 1,
            "../../domain/Notes/resources/js/pages/notes/Show.vue": 2,
            "../../domain/Notes/resources/js/pages/notes/partials/Header.vue": 3,
        });

        expect(Object.keys(table)).toEqual(["ledger/Index", "notes/Show"]);
    });

    it("refuses two files of one page name, naming both", () => {
        const build = () =>
            pageTable({
                "./pages/ledger/Index.vue": 1,
                "../../domain/Ledger/resources/js/pages/ledger/Index.vue": 2,
            });

        expect(build).toThrow(DuplicatePageName);
        expect(build).toThrow(/pages\/ledger\/Index\.vue.*pages\/ledger\/Index\.vue/);
    });
});
