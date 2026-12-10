import { computed, ref, shallowRef } from "vue";

/**
 * Raised by a read that was cancelled before its reply arrived; opening again reads anew.
 */
export class ReadCancelled extends Error {}

type OpenLoad<T> = "idle" | "reading" | "cancelled" | "unreadable" | { reply: T };

export function useLoadOnOpen<I, T>(read: (input: I) => Promise<T | null>, input: () => I) {
    const isOpen = ref(false);
    const loadState = shallowRef<OpenLoad<T>>("idle");
    const status = computed(() => {
        const state = loadState.value;

        if (state === "idle") return "reading";
        if (state === "cancelled") return "unreadable";

        return typeof state === "string" ? state : "read";
    });
    const reply = computed(() => {
        const state = loadState.value;

        return typeof state === "string" ? null : state.reply;
    });

    async function toggle(): Promise<void> {
        isOpen.value = !isOpen.value;
        const canRead = loadState.value === "idle" || loadState.value === "cancelled";

        if (!isOpen.value || !canRead) return;

        loadState.value = "reading";

        try {
            const loaded = await read(input());
            loadState.value = loaded === null ? "unreadable" : { reply: loaded };
        } catch (error) {
            loadState.value = error instanceof ReadCancelled ? "cancelled" : "unreadable";
        }
    }

    return { isOpen, status, reply, toggle };
}
