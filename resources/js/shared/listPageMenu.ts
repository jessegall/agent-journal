import type { ListFrameData, MenuData } from "@/generated/types/core";

/** The menu of a list with the forms its items open, which the frame of the list holds once for both. */
export function listPageMenu({ menu, forms }: ListFrameData): MenuData | null {
    return menu && { ...menu, forms: [...menu.forms, ...forms] };
}
