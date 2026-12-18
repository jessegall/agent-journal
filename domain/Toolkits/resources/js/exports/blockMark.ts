import { translate } from "@shared/translate";
import type { ReaderStateData } from "@generated/types/core";
import type { ImageBlockData } from "@generated/types/toolkits";

/**
 * The mark a toolkit on an image shows: that it was just added, or else its own.
 */
export function blockMarkOf(block: ImageBlockData, isAdded: boolean): ReaderStateData | null | undefined {
    return isAdded ? { label: translate("toolkits.frontend.image.added"), tone: "busy" } : block.mark;
}
