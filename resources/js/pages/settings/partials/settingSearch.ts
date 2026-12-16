import type { SettingData, SettingSearchSectionData } from "@/generated/types/core";

/** A section the search found: its settings that hold the words and whether its domain's row shows above them. */
export type SettingSearchGroup = {
    section: SettingSearchSectionData;
    settings: SettingData[];
    showsSwitch: boolean;
};

/**
 * The sections that hold the words, case ignored: all of a section whose name holds them, with its domain's row first,
 * and of any other the settings whose name or line holds them.
 */
export function searchGroupsOf(sections: readonly SettingSearchSectionData[], words: string): SettingSearchGroup[] {
    const searched = words.trim().toLowerCase();

    return sections.map((section) => groupOf(section, searched)).filter(hasItems);
}

/** How many rows the groups show, the domain rows included. */
export function itemCountOf(groups: readonly SettingSearchGroup[]): number {
    return groups.reduce((count, group) => count + group.settings.length + (group.showsSwitch ? 1 : 0), 0);
}

function groupOf(section: SettingSearchSectionData, searched: string): SettingSearchGroup {
    const isTitleHit = section.title.toLowerCase().includes(searched);
    const found = section.settings.filter((setting) => holdsWords(setting, searched));

    return {
        section,
        settings: isTitleHit ? section.settings : found,
        showsSwitch: isTitleHit && section.domainSwitch !== undefined,
    };
}

function holdsWords(setting: SettingData, searched: string): boolean {
    return `${setting.label} ${setting.description}`.toLowerCase().includes(searched);
}

function hasItems(group: SettingSearchGroup): boolean {
    return group.settings.length > 0 || group.showsSwitch;
}
