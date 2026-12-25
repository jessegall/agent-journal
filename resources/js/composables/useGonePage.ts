import { computed, shallowRef, watch, type ComputedRef } from "vue";
import { isInContents } from "@components/reading/contents";
import type { ReadingContentsData } from "@/generated/types/core";

/** The contents as they are shown, and the address of the page that went from them while it was read; none while it stands. */
interface GonePage {
    shownContents: ComputedRef<ReadingContentsData | null>;
    gonePath: ComputedRef<string | null>;
}

/**
 * Keeps the page that is read in the contents when somebody deletes it meanwhile, until another page is read.
 */
export function useGonePage(contents: () => ReadingContentsData | null, path: () => string): GonePage {
    const lastWithPage = shallowRef<{ path: string; contents: ReadingContentsData | null }>();

    const isGone = computed(() => !isInContents(contents(), path()) && lastWithPage.value?.path === path());

    watch(
        [contents, path],
        ([held, read]) => {
            if (isInContents(held, read)) lastWithPage.value = { path: read, contents: held };
        },
        { immediate: true },
    );

    return {
        shownContents: computed(() => (isGone.value ? (lastWithPage.value?.contents ?? null) : contents())),
        gonePath: computed(() => (isGone.value ? path() : null)),
    };
}
