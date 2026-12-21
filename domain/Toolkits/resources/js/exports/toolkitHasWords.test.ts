import { describe, expect, it } from "vitest";
import { toolkitHasWords } from "./toolkitHasWords";
import type { ToolkitEntryListItemData } from "@generated/types/toolkits";

function item(key: string, label: string, commands: string[]): ToolkitEntryListItemData {
    return {
        key,
        label,
        line: `Custom · ${commands.join(", ")}`,
        usage: "",
        commands,
        summary: "",
        block: undefined,
        href: "",
        icon: "layers",
        iconStatus: null,
        iconStatusLabel: null,
        isUnread: false,
        lineType: null,
        section: null,
        contextMenu: null,
        actions: [],
    };
}

describe("toolkitHasWords", () => {
    const toolkit = item("search", "Search", ["rg", "fd"]);

    it("finds a toolkit by its name, a command and two commands beside each other", () => {
        expect(["sear", " RG ", "rg fd", ""].map((words) => toolkitHasWords(toolkit, words))).toEqual([
            true,
            true,
            true,
            true,
        ]);
    });

    it("does not find a toolkit by where it was made", () => {
        expect(toolkitHasWords(toolkit, "custom")).toBe(false);
    });
});
