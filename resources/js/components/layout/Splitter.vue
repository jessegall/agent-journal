<script setup lang="ts">
import { computed, ref } from "vue";
import { translate } from "@shared/translate";

/**
 * The shared edge between two panes: an 8 px hit strip with a 2 px line on hover, on focus and while dragged. The
 * ratio (0 to 1, the first pane's share) is clamped so each pane keeps 140 px of the span. The arrows along its
 * axis move it 5%, a double click resets it to 50%, and a pointer drag starts after 5 px and snaps to the middle within
 * 12 px of it, its line in the accent colour while it rests there. It stands at its ratio of the positioned parent it is
 * drawn in.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    axis: "x" | "y";
    span: number;
}>();

const ratio = defineModel<number>({ default: 0.5 });

const MIN_PANE = 140;
const STEP = 0.05;
const DRAG_START = 5;
const MIDDLE = 0.5;
const SNAP_DISTANCE = 12;

// ----------[ State ]----------

const dragging = ref(false);
let origin = { point: 0, ratio: 0, moved: false };

// ----------[ Computed ]----------

const lowest = computed(() => Math.min(MIN_PANE / props.span, 0.5));
const highest = computed(() => 1 - lowest.value);
const isSnapped = computed(() => dragging.value && ratio.value === MIDDLE);
const place = computed(() => ({ [props.axis === "x" ? "left" : "top"]: `calc(${ratio.value * 100}% - 4px)` }));

// ----------[ Methods ]----------

function clamp(next: number): number {
    return Math.min(highest.value, Math.max(lowest.value, next));
}

function snapped(next: number): number {
    return Math.abs(next - MIDDLE) * props.span <= SNAP_DISTANCE ? MIDDLE : next;
}

function pointOf(event: PointerEvent): number {
    return props.axis === "x" ? event.clientX : event.clientY;
}

function press(event: PointerEvent): void {
    (event.currentTarget as HTMLElement).setPointerCapture?.(event.pointerId);
    origin = { point: pointOf(event), ratio: ratio.value, moved: false };
    dragging.value = true;
    document.body.classList.add(props.axis === "x" ? "resizing" : "resizing-y");
}

function drag(event: PointerEvent): void {
    if (!dragging.value) {
        return;
    }

    const distance = pointOf(event) - origin.point;
    origin.moved = origin.moved || Math.abs(distance) >= DRAG_START;

    if (origin.moved) {
        ratio.value = snapped(clamp(origin.ratio + distance / props.span));
    }
}

function release(): void {
    dragging.value = false;
    document.body.classList.remove("resizing", "resizing-y");
}

function step(event: KeyboardEvent): void {
    const along = props.axis === "x" ? ["ArrowLeft", "ArrowRight"] : ["ArrowUp", "ArrowDown"];
    const direction = along.indexOf(event.key);

    if (direction === -1) {
        return;
    }

    event.preventDefault();
    ratio.value = clamp(ratio.value + (direction === 0 ? -STEP : STEP));
}
</script>

<template>
    <div
        role="separator"
        tabindex="0"
        :aria-label="translate('core.frontend.layout.splitter.resize_panes')"
        :aria-orientation="axis === 'x' ? 'vertical' : 'horizontal'"
        :aria-valuenow="Math.round(ratio * 100)"
        :aria-valuemin="Math.round(lowest * 100)"
        :aria-valuemax="Math.round(highest * 100)"
        class="group absolute z-(--z-strip) touch-none outline-none"
        :class="axis === 'x' ? 'top-0 h-full w-2 cursor-col-resize' : 'left-0 h-2 w-full cursor-row-resize'"
        :style="place"
        @pointerdown="press"
        @pointermove="drag"
        @pointerup="release"
        @pointercancel="release"
        :data-splitter-snapped="isSnapped || undefined"
        @dblclick="ratio = MIDDLE"
        @keydown="step"
    >
        <span
            aria-hidden="true"
            class="absolute bg-border-3 opacity-0 transition-opacity duration-(--duration-hover) group-hover:opacity-100 group-focus-visible:bg-focus group-focus-visible:opacity-100"
            :class="[
                axis === 'x' ? 'inset-y-0 left-1/2 w-0.5 -translate-x-1/2' : 'inset-x-0 top-1/2 h-0.5 -translate-y-1/2',
                dragging && 'opacity-100',
                isSnapped && 'bg-focus',
            ]"
        />
    </div>
</template>
