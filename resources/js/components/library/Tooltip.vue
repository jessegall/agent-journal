<script setup lang="ts">
import { onBeforeUnmount, ref, useId, type CSSProperties } from "vue";

/**
 * A short label on hover (after a delay) and on keyboard focus; it hides at once on leaving, and on Escape. It opens on
 * the page's top layer, placed by its trigger, so no container that clips its content cuts it off. The trigger in the
 * slot receives the tooltip's id as describedBy for its aria-describedby: the tooltip never holds the only name of a
 * control.
 */
const props = withDefaults(defineProps<{ text: string; side?: "above" | "right" | "left"; delay?: number }>(), {
    side: "above",
    delay: 300,
});

/** The gap between the trigger and the tooltip, in pixels. */
const GAP = 6;

/** The room a tooltip above its trigger takes, in pixels; with less above the trigger it opens below it. */
const ROOM_ABOVE = 32;

const id = useId();
const shown = ref(false);
const trigger = ref<HTMLElement | null>(null);
const place = ref<CSSProperties>({});
let timer: ReturnType<typeof setTimeout> | undefined;

function showSoon(): void {
    timer = setTimeout(show, props.delay);
}

function showAtOnce(event: FocusEvent): void {
    if ((event.target as Element).matches(":focus-visible")) {
        show();
    }
}

function show(): void {
    place.value = placeBy(trigger.value?.getBoundingClientRect());
    shown.value = true;
}

/** Where the tooltip sits on the page: centred above its trigger (below it at the top of the window), or beside it. */
function placeBy(box: DOMRect | undefined): CSSProperties {
    if (box === undefined) {
        return {};
    }

    if (props.side === "right") {
        return { top: `${box.top + box.height / 2}px`, left: `${box.right + GAP}px`, transform: "translateY(-50%)" };
    }

    if (props.side === "left") {
        return { top: `${box.top + box.height / 2}px`, left: `${box.left - GAP}px`, transform: "translate(-100%, -50%)" };
    }

    if (box.top < ROOM_ABOVE) {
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
                    role="tooltip"
                    class="pointer-events-none fixed z-(--z-menu) rounded-control border border-border-2 bg-raised px-2 py-[3px] text-small whitespace-nowrap text-text shadow-pop"
                    :style="place"
                    >{{ text }}</span
                >
            </Teleport>
        </template>
    </span>
</template>
