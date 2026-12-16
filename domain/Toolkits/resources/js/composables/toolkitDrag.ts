import { createDragSession } from "@/composables/dragSession";
import type { ImageBlockData } from "@/generated/types/toolkits";

/** A toolkit that is dragged, from the list or off an image. */
export type ToolkitDrag = {
    block: ImageBlockData;
    isFromImage: boolean;
};

/**
 * The dragging of toolkits between their list, the open image and the small cards of the others.
 */
export const toolkitDrag = createDragSession<ToolkitDrag, "image" | "card" | "list">({
    zones: {
        image: "[data-image-stack]",
        card: "[data-image-card]",
        list: "[data-list-pane]",
    },
    items: "[data-toolkit-block]",
    handle: "[data-toolkit-grip]",
});
