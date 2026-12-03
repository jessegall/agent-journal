// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import FolderReportLine from "./FolderReportLine.vue";

describe("FolderReportLine", () => {
    it("keeps the command out of the DOM until Show is chosen", async () => {
        const codeLine = "issue-once-token-example";
        const view = mount(FolderReportLine, {
            props: {
                codeLine,
                expiresAt: "2026-12-03T14:23:00Z",
                folderName: "photos",
                isLocalInstallation: true,
            },
        });

        expect(view.html()).not.toContain(codeLine);
        await view.get("[data-show-command]").trigger("click");
        expect(view.get("[data-folder-report-command]").text()).toBe(codeLine);
        await view.get("[data-show-command]").trigger("click");
        expect(view.get("[data-folder-report-command]").text()).not.toBe(codeLine);
    });
});
