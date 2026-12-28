<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, useId, useTemplateRef, type CSSProperties } from "vue";
import { WINDOW_EDGE } from "@shared/fixedPosition";
import { keyLabel } from "@shared/keyLabel";

/**
 * A short label once the pointer moves over it (after a delay) and on keyboard focus, on the page's top layer so no
 * container clips it; it hides on leaving and on Escape, and never past the window's edge. A shortcut stands fainter behind the label, and a
 * second line says more about it. The slot's trigger gets its id as describedBy: it never holds a control's only name.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        text: string;
        shortcut?: string;
        line?: string;
        side?: "above" | "right" | "left" | "below";
        delay?: number;
        disabled?: boolean;
    }>(),
    {
        shortcut: undefined,
        line: undefined,
        side: "above",
        delay: 300,
    },
);

const GAP = 6;
const CAPACITY_ABOVE = 32;

// ----------[ State ]----------

const shown = ref(false);
const trigger = ref<HTMLElement | null>(null);
const coordinates = ref<CSSProperties>({});
const tip = useTemplateRef<HTMLElement>("tip");
let timer: ReturnType<typeof setTimeout> | undefined;

// ----------[ Composables ]----------

const id = useId();

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => clearTimeout(timer));

// ----------[ Methods ]----------

function showSoon({ movementX, movementY }: MouseEvent): void {
    const isMoved = movementX !== 0 || movementY !== 0;

    if (isMoved) timer ??= setTimeout(() => void show(), props.delay);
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

    if (props.side === "below") {
        return { top: `${box.bottom + GAP}px`, left: `${box.left + GAP}px` };
    }

    if (box.top < CAPACITY_ABOVE) {
        return { top: `${box.bottom + GAP}px`, left: `${box.left + box.width / 2}px`, transform: "translateX(-50%)" };
    }

    return { top: `${box.top - GAP}px`, left: `${box.left + box.width / 2}px`, transform: "translate(-50%, -100%)" };
}

function hide(): void {
    clearTimeout(timer);
    timer = undefined;
    shown.value = false;
}
</script>

<template>
    <span
        ref="trigger"
        class="inline-flex"
        @mousemove="showSoon"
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
                    class="pointer-events-none fixed z-(--z-menu) rounded-control border border-border-2 bg-raised px-2 py-[3px] text-small text-text shadow-pop"
                    :class="line ? 'max-w-95 [overflow-wrap:anywhere]' : 'whitespace-nowrap'"
                    :style="coordinates"
                >
                    <span>{{ text }}</span>
                    <template v-if="shortcut">
                        <span class="ml-2 text-text-3" data-shortcut>{{ keyLabel(shortcut) }}</span>
                    </template>
                    <template v-if="line">
                        <span class="block text-text-3">{{ line }}</span>
                    </template>
                </span>
            </Teleport>
        </template>
    </span>
</template>
