import { usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref, watch, type ComputedRef, type Ref } from "vue";
import type { FolderList, PluginFolderOfferData, PluginProjectPage } from "@generated/types/plugins";
import { reloadProps } from "@shared/partialReloads";

/** The milliseconds the offers wait after the last key before they are read. */
export const OFFERS_PAUSE = 200;

/** The folders the server offers for the words typed. */
export type FolderOffers = {
    offers: ComputedRef<readonly PluginFolderOfferData[]>;
    isLoading: Ref<boolean>;
    isRead: Ref<boolean>;
};

/**
 * Reads the folders to offer for one list, at once and again after the words change; a newer read replaces the one on
 * its way.
 */
export function useFolderOffers(list: () => FolderList, words: Ref<string>): FolderOffers {
    const page = usePage<PluginProjectPage>();
    const isLoading = ref(true);
    const isRead = ref(false);
    const offers = computed(() => (isRead.value ? (page.props.folderOffers ?? []) : []));

    let current = 0;
    let cancelRead: (() => void) | null = null;
    let timer: ReturnType<typeof setTimeout> | undefined;

    function read(): void {
        const requested = ++current;

        cancelRead?.();
        isLoading.value = true;

        reloadProps({
            only: ["folderOffers"],
            data: { offers: list(), words: words.value.trim() },
            preserveUrl: true,
            showProgress: false,
            onCancelToken: (token) => (cancelRead = token.cancel),
            onSuccess: () => (isRead.value = true),
            onFinish: () => requested === current && (isLoading.value = false),
        });
    }

    read();

    watch(words, () => {
        clearTimeout(timer);
        isLoading.value = true;
        timer = setTimeout(read, OFFERS_PAUSE);
    });

    onBeforeUnmount(() => {
        clearTimeout(timer);
        cancelRead?.();
    });

    return { offers, isLoading, isRead };
}
