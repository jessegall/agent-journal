import { computed, shallowRef, watch, type ComputedRef } from "vue";
import { isInContents, pagePathOf } from "@components/reading/contents";
import type { ReadingContentsData } from "@/generated/types/core";

/**
 * The contents as they are shown, the address of the page that is read, and that address again once the page went from the
 * contents while it was read; none while it stands there.
 */
interface ShownContents {
    shownContents: ComputedRef<ReadingContentsData | null>;
    currentPath: ComputedRef<string>;
    gonePath: ComputedRef<string | null>;
}

/**
 * Finds the page that is read in the contents, from the address of the page or of something beside it. A page somebody
 * deletes meanwhile stays in them until another page is read.
 */
export function useShownContents(contents: () => ReadingContentsData | null, address: () => string): ShownContents {
    const lastWithPage = shallowRef<{ path: string; contents: ReadingContentsData | null }>();

    const currentPath = computed(() => pagePathOf(contents(), address()));
    const isGone = computed(
        () => !isInContents(contents(), currentPath.value) && lastWithPage.value?.path === currentPath.value,
    );

    watch(
        [contents, currentPath],
        ([held, read]) => {
            if (isInContents(held, read)) lastWithPage.value = { path: read, contents: held };
        },
        { immediate: true },
    );

    return {
        shownContents: computed(() => (isGone.value ? (lastWithPage.value?.contents ?? null) : contents())),
        currentPath,
        gonePath: computed(() => (isGone.value ? currentPath.value : null)),
    };
}
