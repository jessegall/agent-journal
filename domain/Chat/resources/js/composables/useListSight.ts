import { onBeforeUnmount, ref, watch, type Ref } from "vue";

type ListSightOptions = {
    list: Ref<HTMLElement | null>;
    content: Ref<HTMLElement | null>;
    onLook: (view: HTMLElement) => void;
};

/**
 * Looks at the list each time another part of it may be on the screen: after a scroll, a change of size and the return
 * to the page. It looks only between startLooking and stopLooking, and at a list that is drawn.
 */
export function useListSight({ list, content, onLook }: ListSightOptions) {
    const isLooking = ref(false);
    const sizes = new ResizeObserver(look);

    function startLooking(): void {
        isLooking.value = true;
        look();
    }

    function stopLooking(): void {
        isLooking.value = false;
    }

    function look(): void {
        const view = list.value;

        if (!isLooking.value) return;

        if (view === null || view.clientHeight === 0) return;

        onLook(view);
    }

    function observe(element: HTMLElement | null, before?: HTMLElement | null): void {
        before?.removeEventListener("scroll", look);
        element?.addEventListener("scroll", look, { passive: true });
        observeSizes();
    }

    function observeSizes(): void {
        const box = content.value?.parentElement;

        sizes.disconnect();

        if (list.value) sizes.observe(list.value);
        if (box) sizes.observe(box);
    }

    watch(list, observe, { immediate: true });
    watch(content, observeSizes);
    document.addEventListener("visibilitychange", look);

    onBeforeUnmount(() => {
        document.removeEventListener("visibilitychange", look);
        list.value?.removeEventListener("scroll", look);
        sizes.disconnect();
    });

    return { look, startLooking, stopLooking };
}

/** How much of the element can be seen in the list, in pixels; nothing or less when it is off the screen. */
export function seenHeight(element: HTMLElement, view: HTMLElement): number {
    const box = element.getBoundingClientRect();
    const shown = view.getBoundingClientRect();

    return Math.min(box.bottom, shown.bottom) - Math.max(box.top, shown.top);
}
