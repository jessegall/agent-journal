import { onBeforeUnmount, onMounted, ref, watch, type Ref } from "vue";

/**
 * How many lines the text in the element has when it is not folded, and whether folding hides some of them; measured
 * again when its width or its text changes. Between the two measures nothing is painted.
 */
export function useFoldedText(
    element: Ref<HTMLElement | null>,
    text: () => string,
    foldedClass: string,
    minimumHidden = 1,
): { lines: Ref<number>; isLong: Ref<boolean> } {
    const lines = ref(0);
    const isLong = ref(false);
    let width = 0;
    let observer: ResizeObserver | undefined;

    function measure(): void {
        const box = element.value;

        if (box === null) return;

        const isFolded = box.classList.contains(foldedClass);

        box.classList.add(foldedClass);
        const folded = box.clientHeight;

        box.classList.remove(foldedClass);
        const whole = box.scrollHeight;

        box.classList.toggle(foldedClass, isFolded);
        lines.value = Math.round(whole / (Number.parseFloat(getComputedStyle(box).lineHeight) || whole || 1));
        isLong.value = whole > folded + minimumHidden;
    }

    function measureWidth(): void {
        const now = element.value?.clientWidth ?? 0;

        if (now === width) return;

        width = now;
        measure();
    }

    onMounted(() => {
        measureWidth();
        observer = new ResizeObserver(measureWidth);
        if (element.value !== null) observer.observe(element.value);
    });

    watch(text, measure, { flush: "post" });
    onBeforeUnmount(() => observer?.disconnect());

    return { lines, isLong };
}
