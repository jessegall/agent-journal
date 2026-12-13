<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, useId, useTemplateRef, type CSSProperties } from "vue";
import { WINDOW_EDGE } from "@/composables/fixedPosition";

/**
 * A short label on hover (after a delay) and on keyboard focus, on the page's top layer so no container clips it; it
 * hides on leaving and on Escape, and never past the window's edge. The slot's trigger gets its id as describedBy: it
 * never holds a control's only name.
 */
const props = withDefaults(
    defineProps<{ text: string; side?: "above" | "right" | "left"; delay?: number; disabled?: boolean }>(),
    {
        side: "above",
        delay: 300,
    },
);

/** The gap between the trigger and the tooltip, in pixels. */
const GAP = 6;

/** The room a tooltip above its trigger takes, in pixels; with less above the trigger it opens below it. */
const CAPACITY_ABOVE = 32;

const id = useId();
const shown = ref(false);
const trigger = ref<HTMLElement | null>(null);
const coordinates = ref<CSSProperties>({});
const tip = useTemplateRef<HTMLElement>("tip");
let timer: ReturnType<typeof setTimeout> | undefined;

function showSoon(): void {
    timer = setTimeout(() => void show(), props.delay);
}

function showAtOnce(event: FocusEvent): void {
    if ((event.target as Element).matches(":focus-visible")) {
        void show();
    }
}

async function show(): Promise<void> {
    if (props.disabled) return;

    coordinates.value = positionBy(trigger.value?.getBoundingClientRect());
    shown.value = true;
    await nextTick();
    keepInWindow();
}

/** Moves a shown tooltip sideways by what it reaches past the window's left or right edge. */
function keepInWindow(): void {
    const box = tip.value?.getBoundingClientRect();

    if (box === undefined) {
        return;
    }

    const pastRight = Math.max(0, box.right - (window.innerWidth - WINDOW_EDGE));
    const pastLeft = Math.max(0, WINDOW_EDGE - box.left);
    const shift = pastLeft - pastRight;

    if (shift !== 0) {
        coordinates.value = { ...coordinates.value, marginLeft: `${shift}px` };
    }
}

/** Where the tooltip sits on the page: centred above its trigger (below it at the top of the window), or beside it. */
function positionBy(box: DOMRect | undefined): CSSProperties {
    if (box === undefined) {
        return {};
    }

    if (props.side === "right") {
        return { top: `${box.top + box.height / 2}px`, left: `${box.right + GAP}px`, transform: "translateY(-50%)" };
    }

    if (props.side === "left") {
        return {
            top: `${box.top + box.height / 2}px`,
            left: `${box.left - GAP}px`,
            transform: "translate(-100%, -50%)",
        };
    }

    if (box.top < CAPACITY_ABOVE) {
        return { top: `${box.bottom + GAP}px`, left: `${box.left + box.width / 2}px`, transform: "translateX(-50%)" };
    }

    return { top: `${box.top - GAP}px`, left: `${box.left + box.width / 2}px`, transform: "translate(-50%, -100%)" };
}

function hide(): void {
    clearTimeout(timer);
    shown.value = false;
}

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <span
        ref="trigger"
        class="inline-flex"
        @mouseenter="showSoon"
        @mouseleave="hide"
        @focusin="showAtOnce"
        @focusout="hide"
        @keydown.esc="hide"
    >
        <slot :described-by="id" />
        <template v-if="shown">
            <Teleport to="body">
                <span
                    :id="id"
                    ref="tip"
                    role="tooltip"
                    class="pointer-events-none fixed z-(--z-menu) rounded-control border border-border-2 bg-raised px-2 py-[3px] text-small whitespace-nowrap text-text shadow-pop"
                    :style="coordinates"
                >
                    {{ text }}
                </span>
            </Teleport>
        </template>
    </span>
</template>
