<script setup lang="ts">
import { computed, onMounted, ref, useTemplateRef } from "vue";

/**
 * A window floating over every page, under dialogs and menus and with nothing greyed behind it: dragged by its title,
 * resized from its lower right corner and always kept inside the screen. Its position is a model, so its owner keeps it.
 */

// ----------[ Types ]----------

export type WindowPosition = {
    left: number;
    top: number;
    width: number;
    height: number;
};

type Gesture = {
    type: "move" | "resize";
    pointerX: number;
    pointerY: number;
    start: WindowPosition;
};

// ----------[ Setup ]----------

const props = defineProps<{
    title: string;
    resizeLabel: string;
}>();

const position = defineModel<WindowPosition>("position", { required: true });

const MIN_WIDTH = 280;
const MIN_HEIGHT = 140;

// ----------[ State ]----------

const root = useTemplateRef<HTMLElement>("root");
const gesture = ref<Gesture | null>(null);

// ----------[ Computed ]----------

const style = computed(() => ({
    left: `${position.value.left}px`,
    top: `${position.value.top}px`,
    width: `${position.value.width}px`,
    height: `${position.value.height}px`,
}));

// ----------[ Lifecycle ]----------

onMounted(() => (position.value = keptInView(position.value)));

// ----------[ Methods ]----------

function startMove(event: PointerEvent): void {
    const target = event.target as HTMLElement;
    const isOnControl = target.closest("button, a, input, select, textarea") !== null;

    if (event.button === 0 && !isOnControl) begin("move", event);
}

function startResize(event: PointerEvent): void {
    if (event.button === 0) begin("resize", event);
}

function begin(type: Gesture["type"], event: PointerEvent): void {
    event.preventDefault();
    root.value?.setPointerCapture?.(event.pointerId);
    gesture.value = { type, pointerX: event.clientX, pointerY: event.clientY, start: { ...position.value } };
}

function follow(event: PointerEvent): void {
    if (!gesture.value) return;

    position.value = keptInView(movedPosition(gesture.value, event));
}

function movedPosition(current: Gesture, event: PointerEvent): WindowPosition {
    const movedX = event.clientX - current.pointerX;
    const movedY = event.clientY - current.pointerY;

    if (current.type === "move")
        return { ...current.start, left: current.start.left + movedX, top: current.start.top + movedY };

    return { ...current.start, width: current.start.width + movedX, height: current.start.height + movedY };
}

function end(event: PointerEvent): void {
    if (root.value?.hasPointerCapture?.(event.pointerId)) root.value.releasePointerCapture(event.pointerId);

    gesture.value = null;
}

function keptInView(wanted: WindowPosition): WindowPosition {
    const width = Math.min(Math.max(wanted.width, MIN_WIDTH), window.innerWidth);
    const height = Math.min(Math.max(wanted.height, MIN_HEIGHT), window.innerHeight);
    const left = Math.min(Math.max(wanted.left, 0), window.innerWidth - width);
    const top = Math.min(Math.max(wanted.top, 0), window.innerHeight - height);

    return { left, top, width, height };
}
</script>

<template>
    <section
        ref="root"
        role="region"
        :aria-label="props.title"
        class="fixed z-(--z-window) flex flex-col overflow-hidden rounded-field border border-line bg-bg-2 shadow-(--shadow-window)"
        :class="{ 'select-none': gesture }"
        :style="style"
        data-floating-window
        @pointermove="follow"
        @pointerup="end"
        @pointercancel="end"
    >
        <header
            class="flex cursor-move items-center gap-2 border-b border-line px-3 py-1.5"
            data-window-title
            @pointerdown="startMove"
        >
            <span class="min-w-0 flex-1 truncate text-small text-text-3" v-text="props.title" />
            <slot name="controls" />
        </header>
        <div class="min-h-0 flex-1 overflow-auto"><slot /></div>
        <div
            role="separator"
            :aria-label="props.resizeLabel"
            class="absolute right-0 bottom-0 size-3 cursor-se-resize"
            data-window-resize
            @pointerdown.stop="startResize"
        />
    </section>
</template>
