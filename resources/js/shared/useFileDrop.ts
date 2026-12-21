import { ref, type Ref } from "vue";
import { transferredFiles } from "./transferredFiles";

/**
 * Takes the files dropped on an element, with the events to give it, and tells whether files hang above it. Anything
 * else that is dragged, such as a tab, is left alone.
 */
export function useFileDrop(add: (files: File[]) => void): {
    isFileAbove: Ref<boolean>;
    dropEvents: Record<"dragenter" | "dragover" | "dragleave" | "drop", (event: DragEvent) => void>;
} {
    const isFileAbove = ref(false);
    let depth = 0;

    function holdsFiles(event: DragEvent): boolean {
        return event.dataTransfer?.types.includes("Files") ?? false;
    }

    function moveBy(event: DragEvent, step: number): void {
        if (!holdsFiles(event)) return;

        event.preventDefault();
        depth = Math.max(0, depth + step);
        isFileAbove.value = depth > 0;
    }

    function drop(event: DragEvent): void {
        if (!holdsFiles(event)) return;

        // The browser would leave the page for the file otherwise.
        event.preventDefault();
        depth = 0;
        isFileAbove.value = false;

        const files = transferredFiles(event.dataTransfer);

        if (files.length > 0) add(files);
    }

    return {
        isFileAbove,
        dropEvents: {
            dragenter: (event) => moveBy(event, 1),
            dragover: (event) => moveBy(event, 0),
            dragleave: (event) => moveBy(event, -1),
            drop,
        },
    };
}
