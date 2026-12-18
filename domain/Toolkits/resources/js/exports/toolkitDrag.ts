import { createDragSession } from "@/composables/dragSession";
import type { DeepReadonly } from "vue";
import type { ImageBlockData } from "@/generated/types/toolkits";

/** A toolkit that is dragged, from the list or off an image. */
export type ToolkitDrag = {
    block: ImageBlockData;
    isFromImage: boolean;
};

/**
 * The dragging of toolkits between the chooser beside the open image and the image itself.
 */
export const toolkitDrag = createDragSession<ToolkitDrag, "image" | "chooser">({
    zones: {
        image: "[data-image-stack]",
        chooser: "[data-toolkit-chooser]",
    },
    items: "[data-toolkit-block]",
    handle: "[data-toolkit-grip]",
});

/** The toolkit dragged from the list beside an image, on its way onto the image; null while none is. */
export function draggedOn(): DeepReadonly<ImageBlockData> | null {
    const item = toolkitDrag.drag.value?.item;

    return item?.isFromImage === false ? item.block : null;
}
