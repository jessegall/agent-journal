import type { ListPageItemData, ListSectionData } from "@/generated/types/core";

/** The items of one page that stand in one section, with its heading; none for items that need no heading. */
export type SectionItems<TItem extends ListPageItemData> = {
    key: string;
    heading: ListSectionData | null;
    items: TItem[];
};

/**
 * The items of a page under the sections they stand in, without the sections that have none on this page; all of them
 * together for a page that is one list. The rest needs no heading while it is the only section.
 */
export function itemsBySection<TItem extends ListPageItemData>(
    items: TItem[],
    sections: ListSectionData[],
): SectionItems<TItem>[] {
    if (sections.length === 0) return [{ key: "items", heading: null, items }];

    return sections
        .map((section) => ({
            key: section.key,
            heading: section.isRest && sections.length === 1 ? null : section,
            items: items.filter((item) => item.section === section.key),
        }))
        .filter((section) => section.items.length > 0);
}
