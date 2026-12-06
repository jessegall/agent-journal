<script setup lang="ts">
import { computed, onMounted, ref } from "vue";

export type WindowFrame = { left: number; top: number; width: number; height: number };

/**
 * A window floating over the page: dragged by any element inside it marked data-window-handle, resized from its
 * bottom right corner, and always kept inside the viewport. Its frame is a model, so the owner can keep it.
 */
const props = withDefaults(defineProps<{ label: string; minWidth?: number; minHeight?: number }>(), {
    minWidth: 280,
    minHeight: 160,
});

const frame = defineModel<WindowFrame>("frame", { required: true });

type Gesture = { type: "move" | "resize"; pointerX: number; pointerY: number; start: WindowFrame };

const root = ref<HTMLElement | null>(null);
const gesture = ref<Gesture | null>(null);
const style = computed(() => ({
    left: `${frame.value.left}px`,
    top: `${frame.value.top}px`,
    width: `${frame.value.width}px`,
    height: `${frame.value.height}px`,
}));

onMounted(() => (frame.value = keptInView(frame.value)));

function startMove(event: PointerEvent): void {
    const target = event.target as HTMLElement;
    const isOnHandle = target.closest("[data-window-handle]") !== null;
    const isOnControl = target.closest("button, a, input, select, textarea, [role='button']") !== null;

    if (event.button === 0 && isOnHandle && !isOnControl) {
        begin("move", event);
    }
}

function startResize(event: PointerEvent): void {
    if (event.button === 0) {
        begin("resize", event);
    }
}

function begin(type: Gesture["type"], event: PointerEvent): void {
    event.preventDefault();
    root.value?.setPointerCapture(event.pointerId);
    gesture.value = { type, pointerX: event.clientX, pointerY: event.clientY, start: { ...frame.value } };
}

function follow(event: PointerEvent): void {
    const current = gesture.value;

    if (current === null) {
        return;
    }

    const movedX = event.clientX - current.pointerX;
    const movedY = event.clientY - current.pointerY;
    const next = current.type === "move"
        ? { ...current.start, left: current.start.left + movedX, top: current.start.top + movedY }
        : { ...current.start, width: current.start.width + movedX, height: current.start.height + movedY };

    frame.value = keptInView(next);
}

function end(event: PointerEvent): void {
    if (root.value?.hasPointerCapture(event.pointerId)) {
        root.value.releasePointerCapture(event.pointerId);
    }

    gesture.value = null;
}

function keptInView(wanted: WindowFrame): WindowFrame {
    const width = Math.min(Math.max(wanted.width, props.minWidth), window.innerWidth);
    const height = Math.min(Math.max(wanted.height, props.minHeight), window.innerHeight);
    const left = Math.min(Math.max(wanted.left, 0), window.innerWidth - width);
    const top = Math.min(Math.max(wanted.top, 0), window.innerHeight - height);

    return { left, top, width, height };
}
</script>

<template>
    <Teleport to="body">
        <section
            ref="root"
            role="region"
            :aria-label="label"
            class="fixed z-(--z-window) flex flex-col overflow-hidden rounded-card border border-border-2 bg-raised shadow-(--shadow-window)"
            :class="{ 'select-none': gesture !== null }"
            :style="style"
            data-floating-window
            @pointerdown="startMove"
            @pointermove="follow"
            @pointerup="end"
            @pointercancel="end"
        >
            <div class="min-h-0 flex-1 overflow-auto">
                <slot />
            </div>
            <div
                role="separator"
                aria-label="Resize"
                class="absolute right-0 bottom-0 size-3 cursor-se-resize"
                data-window-resize
                @pointerdown.stop="startResize"
            />
        </section>
    </Teleport>
</template>
