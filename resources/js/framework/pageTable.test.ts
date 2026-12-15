import { describe, expect, it } from "vitest";
import { DuplicatePageName, pageTable } from "./pageTable";

describe("pageTable", () => {
    it("names each page by its path under its pages folder and leaves partials out", () => {
        const table = pageTable({
            "./pages/tasks/Index.vue": 1,
            "../../domain/Chat/resources/js/pages/chat/Show.vue": 2,
            "../../domain/Chat/resources/js/pages/chat/partials/Header.vue": 3,
        });

        expect(Object.keys(table)).toEqual(["tasks/Index", "chat/Show"]);
    });

    it("refuses two files of one page name, naming both", () => {
        const build = () =>
            pageTable({
                "./pages/tasks/Index.vue": 1,
                "../../domain/Tasks/resources/js/pages/tasks/Index.vue": 2,
            });

        expect(build).toThrow(DuplicatePageName);
        expect(build).toThrow(/pages\/tasks\/Index\.vue.*pages\/tasks\/Index\.vue/);
    });
});
