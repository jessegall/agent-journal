import { describe, expect, it } from "vitest";
import type { DomainSwitchData, SettingData, SettingSearchSectionData } from "@/generated/types/core";
import { itemCountOf, searchGroupsOf } from "./settingSearch";

function setting(key: string, label: string, description = "What it does."): SettingData {
    return {
        key,
        label,
        description,
        group: "domain",
        type: "number",
        value: 5,
        default: 5,
        defaultText: "5 steps",
        unit: "steps",
        isChanged: false,
        resetLabel: "Reset to 5 steps",
    };
}

const memorySwitch = { label: "Memory" } as DomainSwitchData;

const sections: SettingSearchSectionData[] = [
    {
        title: "Agents",
        groupLabel: "Journal",
        href: "/settings",
        settings: [setting("agents.steps", "Steps before a check"), setting("offline", "Offline after")],
        domainSwitch: null,
    },
    {
        title: "Memory",
        groupLabel: "Domain",
        href: "/settings/domains/memory",
        settings: [setting("memory.steps", "Steps before a memory"), setting("memory.limit", "Memories shown")],
        domainSwitch: memorySwitch,
    },
];

describe("the search across the settings", () => {
    it("finds the settings whose name or line holds the words, case ignored, in each section", () => {
        const groups = searchGroupsOf(sections, " STEPS ");

        expect(groups.map((group) => group.settings.map((found) => found.key))).toEqual([
            ["agents.steps"],
            ["memory.steps"],
        ]);
        expect(itemCountOf(groups)).toBe(2);
    });

    it("shows a whole section with its domain's row first when its name holds the words", () => {
        const groups = searchGroupsOf(sections, "memory");

        expect(groups).toHaveLength(1);
        expect(groups[0].showsSwitch).toBe(true);
        expect(groups[0].settings).toHaveLength(2);
        expect(itemCountOf(groups)).toBe(3);
    });

    it("leaves out every section without a match", () => {
        expect(searchGroupsOf(sections, "colour")).toEqual([]);
    });
});
