import { useEventListener, useFullscreen } from "@vueuse/core";
import { computed, ref, type Ref } from "vue";

/**
 * Gives an element the whole screen, or has it cover the window where the browser has no full screen or refuses it.
 */
export function useFullScreen(target: Ref<HTMLElement | null>) {
    const screen = useFullscreen(target, { autoExit: true });
    const covers = ref(false);
    const isFull = computed(() => screen.isFullscreen.value || covers.value);

    async function enter(): Promise<void> {
        if (!screen.isSupported.value) {
            covers.value = true;

            return;
        }

        try {
            await screen.enter();
        } catch {
            covers.value = true;
        }
    }

    async function leave(): Promise<void> {
        if (covers.value) {
            covers.value = false;

            return;
        }

        await screen.exit();
    }

    useEventListener("keydown", (event: KeyboardEvent) => {
        if (event.key === "Escape") covers.value = false;
    });

    return { isFull, enter, leave };
}
