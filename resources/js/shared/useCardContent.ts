import { router } from "@inertiajs/vue3";
import { onMounted, ref, watch, type Ref } from "vue";

/** The prop that holds what each open card of a page shows, by the key of the card. */
const CONTENTS = "cardContents";

/** The name of the prop with one value of the card, or with all of them. */
export function cardValueName(key: string, value?: string): string {
    return value === undefined ? `${CONTENTS}.${key}` : `${CONTENTS}.${key}.${value}`;
}

/**
 * Reads what a floating card shows when it opens and lets go of it when it closes, so nothing keeps it up to date while
 * nobody sees it. One that stays open while its page changes is read again for the new page.
 */
export function useCardContent(
    key: string,
    isOpen: () => boolean,
    address: () => string,
): { hasFailed: Ref<boolean>; read: () => void } {
    const hasFailed = ref(false);

    watch(isOpen, (open) => (open ? read() : letGo()));
    watch(address, () => isOpen() && read());
    onMounted(() => isOpen() && read());

    function read(): void {
        hasFailed.value = false;

        router.reload({
            only: [cardValueName(key)],
            preserveErrors: true,
            onSuccess: () => (isOpen() ? undefined : letGo()),
            onHttpException: fail,
            onNetworkError: fail,
        });
    }

    function fail(): false {
        hasFailed.value = true;

        return false;
    }

    function letGo(): void {
        router.replaceProp(cardValueName(key), () => undefined);
    }

    return { hasFailed, read };
}
