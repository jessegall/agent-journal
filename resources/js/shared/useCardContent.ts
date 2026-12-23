import { router, usePage } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";

/** The prop that holds what each open card of a page shows, by the key of the card. */
const CONTENTS = "cardContents";

/** The name of the prop with one value of the card, or with all of them. */
export function cardValueName(key: string, value?: string): string {
    return value === undefined ? `${CONTENTS}.${key}` : `${CONTENTS}.${key}.${value}`;
}

/**
 * Reads what a floating card shows when it opens and lets go of it when it closes, so nothing keeps it up to date while
 * nobody sees it. One that stays open while its page changes is read again, as a visit brings a page without it, also when
 * the visit only opens a record beside the same page.
 */
export function useCardContent(
    key: string,
    isOpen: () => boolean,
    address: () => string,
): { hasFailed: Ref<boolean>; read: () => void } {
    const page = usePage<{ cardContents?: Record<string, unknown> }>();
    const hasFailed = ref(false);
    let hasLeft = false;

    watch(isOpen, (open) => (open ? read() : letGo()));
    watch([address, () => pathOf(page.url), isMissing], ([place], [placeBefore]) => {
        if (isOpen() && (place !== placeBefore || isMissing())) read();
    });
    onBeforeUnmount(() => {
        hasLeft = true;
        letGo();
    });
    onMounted(() => isOpen() && read());

    function read(): void {
        hasFailed.value = false;

        router.reload({
            only: [cardValueName(key)],
            preserveErrors: true,
            onSuccess: () => (isOpen() && !hasLeft ? undefined : letGo()),
            onHttpException: fail,
            onNetworkError: fail,
        });
    }

    function isMissing(): boolean {
        return page.props.cardContents?.[key] === undefined;
    }

    function fail(): false {
        hasFailed.value = true;

        return false;
    }

    /** Leaves alone a page that holds nothing of the card, such as the one the viewer went to. */
    function letGo(): void {
        if (isMissing()) return;

        router.replaceProp(cardValueName(key), () => undefined);
    }

    return { hasFailed, read };
}

function pathOf(address: string): string {
    return address.split("?")[0];
}
