// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import FolderReportLine from "./FolderReportLine.vue";

describe("FolderReportLine", () => {
    it("names the folder the browser chose as where to run the command", () => {
        const view = mount(FolderReportLine, {
            props: { codeLine: "issue-once-token-example", expiresAt: "2026-12-03T14:23:00Z", folderName: "photos" },
        });

        expect(view.get("[data-folder-report-line]").text()).toContain("photos");
    });
});
