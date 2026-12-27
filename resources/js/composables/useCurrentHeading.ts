import { onBeforeUnmount, onMounted, ref, type Ref } from "vue";
import type { ReaderOutlineData } from "@/generated/types/core";
import { prefersReducedMotion } from "@shared/reducedMotion";

/** How far below the top of its reader a heading may stand and still be the one being read. */
const READING_LINE = 96;

/** Follows which heading of a text is being read, and takes the reader to another one. */
export function useCurrentHeading(outline: () => ReaderOutlineData | undefined): {
    current: Ref<string | undefined>;
    goTo: (anchor: string) => void;
} {
    const current = ref<string>();

    function follow(): void {
        const entries = outline()?.entries ?? [];

        const passed = entries.filter((entry) => {
            const heading = document.getElementById(entry.anchor);
            const top = heading?.closest("[data-reader-scroll]")?.getBoundingClientRect().top ?? 0;

            return heading !== null && heading.getBoundingClientRect().top - top <= READING_LINE;
        });

        current.value = (passed.at(-1) ?? entries[0])?.anchor;
    }

    function goTo(anchor: string): void {
        const heading = document.getElementById(anchor);

        if (heading === null) return;

        const isStill = prefersReducedMotion();

        heading.style.scrollMarginTop = "4rem";
        heading.scrollIntoView({ behavior: isStill ? "auto" : "smooth", block: "start" });
        heading.tabIndex = -1;
        heading.focus({ preventScroll: true });
    }

    onMounted(() => {
        follow();
        document.addEventListener("scroll", follow, { capture: true, passive: true });
    });

    onBeforeUnmount(() => document.removeEventListener("scroll", follow, { capture: true }));

    return { current, goTo };
}
