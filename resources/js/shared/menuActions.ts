import type { MenuData, PageActionData, PageMenuActionData } from "@/generated/types/core";

/** The page actions of a menu, group after group, as the menu lists them: the delete last. */
export function pageActionsOf(menu: MenuData | null): PageActionData[] {
    if (menu === null) return [];

    return menu.groups
        .flatMap((group) => group.items)
        .flatMap((item) => (item.action?.type === "page" ? [(item.action as PageMenuActionData).page] : []));
}
