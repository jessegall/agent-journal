import { usePage } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, ref, watch, type ComputedRef, type Ref } from "vue";

const PARAMETER = "at";
const LIT_FOR = 2000;

/**
 * The message a panel beside a chat opens at, which its address names: once the panel holds it, it stands in the middle
 * and is lit for a moment. What is added to the panel later does not move the reader again.
 */
export function useOpenedMessage(
    list: Ref<HTMLElement | null>,
    ids: () => string[],
): { openedId: ComputedRef<string | null>; litId: Ref<string | null> } {
    const page = usePage();
    const litId = ref<string | null>(null);
    let timer: number | undefined;

    const openedId = computed(() => new URL(page.url, window.location.origin).searchParams.get(PARAMETER));
    const heldId = computed(() => (openedId.value !== null && ids().includes(openedId.value) ? openedId.value : null));

    async function show(id: string | null): Promise<void> {
        window.clearTimeout(timer);
        litId.value = null;

        if (id === null) return;

        await nextTick();
        await scrollsRestored();

        if (id !== heldId.value) return;

        list.value?.querySelector(`[data-message-id="${CSS.escape(id)}"]`)?.scrollIntoView({ block: "center" });
        litId.value = id;
        timer = window.setTimeout(() => (litId.value = null), LIT_FOR);
    }

    watch([heldId, list], ([id]) => void show(id), { immediate: true, flush: "post" });
    onBeforeUnmount(() => window.clearTimeout(timer));

    return { openedId, litId };
}

/** Inertia puts every list back where it stood in the first frame after a visit: from the next one on a list may move. */
async function scrollsRestored(): Promise<void> {
    await nextFrame();
    await nextFrame();
}

function nextFrame(): Promise<number> {
    return new Promise((resolve) => window.requestAnimationFrame(resolve));
}
