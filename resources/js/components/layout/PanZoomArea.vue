<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import { hasCommandKey } from "@shared/hasCommandKey";
import {
    fitDrawing,
    gridStep,
    keepInView,
    moveDrawing,
    showDrawing,
    showDrawingFromLeft,
    zoomDrawing,
    type DrawingView,
    type Point,
    type Size,
} from "@shared/panZoom";
import { translate } from "@shared/translate";

/**
 * An area that shows a drawing of any size: dragged or scrolled to move it, zoomed with the keys, the buttons or a pinch,
 * and fitted whole with one button. It never leaves the area past its own edges, and a grid behind it moves and zooms along.
 * It stays centred when the area changes its width; one that starts left shows its left side first when it is too wide. The
 * drawing is the default slot, at its own size; the slot `tools` takes buttons beside those for zooming.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    width: number;
    height: number;
    label: string;
    startsLeft?: boolean;
}>();

const ZOOM_STEP = 1.2;
const MOVE_STEP = 48;
const DRAG_START = 4;

const KEYS: Record<string, () => void> = {
    ArrowLeft: () => change(moveDrawing(view.value, MOVE_STEP, 0)),
    ArrowRight: () => change(moveDrawing(view.value, -MOVE_STEP, 0)),
    ArrowUp: () => change(moveDrawing(view.value, 0, MOVE_STEP)),
    ArrowDown: () => change(moveDrawing(view.value, 0, -MOVE_STEP)),
    "+": () => zoom(ZOOM_STEP),
    "=": () => zoom(ZOOM_STEP),
    "-": () => zoom(1 / ZOOM_STEP),
    "0": fit,
};

// ----------[ State ]----------

const frame = useTemplateRef<HTMLElement>("frame");
const area = ref<Size>({ width: 0, height: 0 });
const view = ref<DrawingView>({ scale: 1, x: 0, y: 0 });
const isMoved = ref(false);
const isDragging = ref(false);
let pressed: Point | null = null;
let observer: ResizeObserver | null = null;

// ----------[ Computed ]----------

const drawing = computed<Size>(() => ({ width: props.width, height: props.height }));

const grid = computed(() => {
    const step = gridStep(view.value.scale);

    return { backgroundSize: `${step}px ${step}px`, backgroundPosition: `${view.value.x}px ${view.value.y}px` };
});

const transform = computed(() => `translate(${view.value.x}px, ${view.value.y}px) scale(${view.value.scale})`);

// ----------[ Watchers ]----------

watch(drawing, measure);

// ----------[ Lifecycle ]----------

onMounted(() => {
    measure();
    observer = new ResizeObserver(measure);
    observer.observe(frame.value!);
});

onBeforeUnmount(() => observer?.disconnect());

// ----------[ Methods ]----------

function measure(): void {
    if (frame.value === null) return;

    const next = { width: frame.value.clientWidth, height: frame.value.clientHeight };
    const widened = next.width - area.value.width;
    const show = props.startsLeft ? showDrawingFromLeft : showDrawing;
    area.value = next;
    view.value = isMoved.value ? kept(moveDrawing(view.value, widened / 2, 0)) : show(next, drawing.value);
}

function kept(next: DrawingView): DrawingView {
    return keepInView(next, area.value, drawing.value);
}

function change(next: DrawingView): void {
    isMoved.value = true;
    view.value = kept(next);
}

function zoom(factor: number, point: Point = { x: area.value.width / 2, y: area.value.height / 2 }): void {
    change(zoomDrawing(view.value, factor, point));
}

function fit(): void {
    change(fitDrawing(area.value, drawing.value));
}

function positionOf(event: MouseEvent): Point {
    const box = frame.value?.getBoundingClientRect();

    return { x: event.clientX - (box?.left ?? 0), y: event.clientY - (box?.top ?? 0) };
}

function scroll(event: WheelEvent): void {
    if (hasCommandKey(event)) return zoom(Math.exp(-event.deltaY / 200), positionOf(event));

    change(moveDrawing(view.value, -event.deltaX, -event.deltaY));
}

function press(event: PointerEvent): void {
    if (event.button === 0) pressed = { x: event.clientX, y: event.clientY };
}

function drag(event: PointerEvent): void {
    if (pressed === null) return;

    const across = event.clientX - pressed.x;
    const down = event.clientY - pressed.y;

    if (!isDragging.value && Math.hypot(across, down) < DRAG_START) return;

    frame.value?.setPointerCapture?.(event.pointerId);
    isDragging.value = true;
    pressed = { x: event.clientX, y: event.clientY };
    change(moveDrawing(view.value, across, down));
}

function release(): void {
    pressed = null;
    isDragging.value = false;
}

function pressKey(event: KeyboardEvent): void {
    const action = KEYS[event.key];

    if (action === undefined || event.altKey || hasCommandKey(event)) return;

    event.preventDefault();
    action();
}
</script>

<template>
    <div
        ref="frame"
        role="group"
        tabindex="0"
        class="relative min-h-0 flex-1 touch-none bg-[linear-gradient(to_right,var(--color-line)_1px,transparent_1px),linear-gradient(to_bottom,var(--color-line)_1px,transparent_1px)] overflow-hidden outline-none select-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        :class="isDragging ? 'cursor-grabbing' : 'cursor-grab'"
        :style="grid"
        :aria-label="label"
        data-pan-zoom
        @wheel.prevent="scroll"
        @pointerdown="press"
        @pointermove="drag"
        @pointerup="release"
        @pointercancel="release"
        @keydown.self="pressKey"
    >
        <div
            class="absolute top-0 left-0 origin-top-left"
            :style="{ width: `${width}px`, height: `${height}px`, transform }"
            data-pan-zoom-drawing
        >
            <slot />
        </div>
        <div
            class="absolute right-3 bottom-3 flex cursor-default items-center rounded-control border border-border-2 bg-bg"
            data-pan-zoom-tools
            @pointerdown.stop
        >
            <div class="flex items-center gap-0.5 p-0.5">
                <IconButton
                    icon="minimize"
                    size="sm"
                    :label="translate('core.frontend.layout.pan_zoom_area.zoom_out')"
                    @click="zoom(1 / ZOOM_STEP)"
                />
                <span class="w-9 text-center text-badge text-text-3 tabular-nums" aria-hidden="true">
                    {{ Math.round(view.scale * 100) }}%
                </span>
                <IconButton
                    icon="plus"
                    size="sm"
                    :label="translate('core.frontend.layout.pan_zoom_area.zoom_in')"
                    @click="zoom(ZOOM_STEP)"
                />
                <IconButton
                    icon="wide"
                    size="sm"
                    :label="translate('core.frontend.layout.pan_zoom_area.fit_it_all')"
                    @click="fit"
                />
            </div>
            <slot name="tools" />
        </div>
    </div>
</template>
