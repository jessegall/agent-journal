import { nextTick, onBeforeUnmount, ref, watch, type Ref } from "vue";

/** Keeps the box at its end while lines arrive, unless the reader scrolled away. */
export function useStickToEnd(box: Ref<HTMLElement | null>, lines: () => unknown): { isSticking: Ref<boolean> } {
    const isSticking = ref(true);
    let timer: number | undefined;

    function isAtEnd(element: HTMLElement): boolean {
        return element.scrollHeight - element.scrollTop - element.clientHeight <= 16;
    }

    function onScroll(): void {
        if (box.value !== null) isSticking.value = isAtEnd(box.value);
    }

    function startTimer(): void {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => (isSticking.value = true), 20_000);
    }

    function stopTimer(): void {
        window.clearTimeout(timer);
    }

    async function stickToEnd(): Promise<void> {
        if (!isSticking.value) return;

        await nextTick();
        box.value?.scrollTo({ top: box.value.scrollHeight, behavior: "instant" });
    }

    watch(
        box,
        (element, previous) => {
            previous?.removeEventListener("scroll", onScroll);
            previous?.removeEventListener("pointerleave", startTimer);
            previous?.removeEventListener("pointerenter", stopTimer);
            element?.addEventListener("scroll", onScroll, { passive: true });
            element?.addEventListener("pointerleave", startTimer);
            element?.addEventListener("pointerenter", stopTimer);
        },
        { immediate: true },
    );
    watch(lines, stickToEnd);
    onBeforeUnmount(() => {
        stopTimer();
        box.value?.removeEventListener("scroll", onScroll);
    });

    return { isSticking };
}
