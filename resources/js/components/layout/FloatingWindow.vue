<script setup lang="ts">
import { computed, onMounted, ref, useTemplateRef } from "vue";
import { showInTopLayer } from "@/composables/overlayLayer";

/**
 * A window floating over every page, under dialogs and menus and with nothing greyed behind it: dragged by its title,
 * resized from its lower right corner and always kept inside the screen. With the title focused, the arrows move it (8
 * pixels, 32 with Shift, resizing with Alt), Enter keeps it and Escape undoes it; at the bottom it spans the screen. Its
 * position is a model, so its owner keeps it. One with an order stands among windows that cover each other, below the
 * menus and dialogs of the page; any other stands above the whole page.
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
    isAtBottom?: boolean;
    order?: number;
    isInFront?: boolean;
    smallest?: { width: number; height: number };
}>();

const position = defineModel<WindowPosition>("position", { required: true });

const SMALLEST = { width: 280, height: 140 };
const KEY_STEP = 8;
const SHIFTED_KEY_STEP = 32;

const ARROWS: Record<string, [number, number]> = {
    ArrowLeft: [-1, 0],
    ArrowRight: [1, 0],
    ArrowUp: [0, -1],
    ArrowDown: [0, 1],
};

// ----------[ State ]----------

const root = useTemplateRef<HTMLElement>("root");
const gesture = ref<Gesture | null>(null);
const keyStart = ref<WindowPosition | null>(null);
const titleBar = useTemplateRef<HTMLElement>("titleBar");

// ----------[ Computed ]----------

const style = computed(() => ({ ...styleOfPosition(), ...styleOfOrder() }));
const isStacked = computed(() => props.order !== undefined);

// ----------[ Lifecycle ]----------

onMounted(() => {
    position.value = keptInView(position.value);

    if (root.value && !isStacked.value) {
        showInTopLayer(root.value);
    }
});

// ----------[ Methods ]----------

function styleOfPosition(): Record<string, string> {
    if (props.isAtBottom) return {};

    return {
        left: `${position.value.left}px`,
        top: `${position.value.top}px`,
        width: `${position.value.width}px`,
        height: `${position.value.height}px`,
    };
}

function styleOfOrder(): Record<string, string> {
    return isStacked.value ? { zIndex: `calc(var(--z-window) + ${props.order})` } : {};
}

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

function followKey(event: KeyboardEvent): void {
    const arrow = ARROWS[event.key];

    if (arrow) return stepBy(event, arrow);
    if (event.key === "Enter") keyStart.value = null;
    if (event.key === "Escape" && keyStart.value) undoKeys(event);
}

function stepBy(event: KeyboardEvent, [x, y]: [number, number]): void {
    event.preventDefault();
    keyStart.value ??= { ...position.value };

    const step = event.shiftKey ? SHIFTED_KEY_STEP : KEY_STEP;
    const current = position.value;
    const next = event.altKey
        ? { ...current, width: current.width + x * step, height: current.height + y * step }
        : { ...current, left: current.left + x * step, top: current.top + y * step };

    position.value = keptInView(next);
}

function undoKeys(event: KeyboardEvent): void {
    event.stopPropagation();
    position.value = keyStart.value ?? position.value;
    keyStart.value = null;
}

function focusTitle(): void {
    titleBar.value?.focus();
}

function end(event: PointerEvent): void {
    if (root.value?.hasPointerCapture?.(event.pointerId)) root.value.releasePointerCapture(event.pointerId);

    gesture.value = null;
}

function keptInView(wanted: WindowPosition): WindowPosition {
    const smallest = props.smallest ?? SMALLEST;
    const width = Math.min(Math.max(wanted.width, smallest.width), window.innerWidth);
    const height = Math.min(Math.max(wanted.height, smallest.height), window.innerHeight);
    const left = Math.min(Math.max(wanted.left, 0), window.innerWidth - width);
    const top = Math.min(Math.max(wanted.top, 0), window.innerHeight - height);

    return { left, top, width, height };
}

// ----------[ Exports ]----------

defineExpose({
    focusTitle,
});
</script>

<template>
    <section
        ref="root"
        role="region"
        :popover.attr="isStacked ? undefined : 'manual'"
        :aria-label="props.title"
        class="fixed inset-auto m-0 flex flex-col overflow-hidden border bg-bg-2 p-0 [--icon-ground:var(--bg-2)] text-text shadow-(--shadow-window)"
        :class="{
            'select-none': gesture,
            'inset-x-0 bottom-0 max-h-[50dvh]': isAtBottom,
            'rounded-field': !isAtBottom,
            'border-line': !isStacked,
            'border-border-2': isStacked && !isInFront,
            'border-border-3': isInFront,
        }"
        :style="style"
        data-floating-window
        @pointermove="follow"
        @pointerup="end"
        @pointercancel="end"
    >
        <header
            ref="titleBar"
            tabindex="0"
            class="flex cursor-move items-center gap-2 border-b border-line px-3 py-1.5"
            data-window-title
            @pointerdown="startMove"
            @keydown="followKey"
        >
            <slot name="title">
                <span class="min-w-0 flex-1 truncate text-small text-text-3" v-text="props.title" />
            </slot>
            <slot name="controls" />
        </header>
        <div class="min-h-0 flex-1 overflow-auto"><slot /></div>
        <template v-if="!isAtBottom">
            <div
                role="separator"
                :aria-label="props.resizeLabel"
                class="absolute right-0 bottom-0 size-3.5 cursor-se-resize text-text-4"
                data-window-resize
                @pointerdown.stop="startResize"
            >
                <svg
                    viewBox="0 0 9 9"
                    fill="none"
                    stroke="currentColor"
                    stroke-linecap="round"
                    aria-hidden="true"
                    class="absolute right-[3px] bottom-[3px] size-[9px]"
                >
                    <path d="M8 1 1 8M8 5 5 8" />
                </svg>
            </div>
        </template>
    </section>
</template>
