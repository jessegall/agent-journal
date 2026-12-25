import { hasFloatingChat } from "@domain/chat/exports/floatingChat";
import { onBeforeUnmount, watch } from "vue";
import { useReadingPage } from "@/composables/readingPage";

/** Lets the reading page keep room beside it while a chat stands in a window over it. */
export function useRoomForChat(): void {
    const reading = useReadingPage();

    function keepRoom(isOpen: boolean): void {
        if (reading) reading.hasWindowBeside.value = isOpen;
    }

    watch(hasFloatingChat, keepRoom, { immediate: true });
    onBeforeUnmount(() => keepRoom(false));
}
