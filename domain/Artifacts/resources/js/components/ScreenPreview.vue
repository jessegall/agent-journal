<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, shallowRef } from "vue";
import type { ArtifactPreviewData } from "@generated/types/artifacts";
import ScreenFrame from "./ScreenFrame.vue";

/**
 * One screen drawn small, as wide as its shape, with its name under it, which opens the artifact on that screen. A
 * screen that cannot be shown says why in its place; a pointer that hovers enlarges the part under it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    screen: ArtifactPreviewData;
}>();

const PLAIN_SHAPE = 4 / 3;
const NARROWEST_SHAPE = 9 / 20;
const WIDEST_SHAPE = 2.2;

// ----------[ State ]----------

const pointedAt = shallowRef<{ x: number; y: number } | null>(null);

// ----------[ Computed ]----------

const shape = computed(() => {
    const { frame } = props.screen;
    const own = frame?.height ? frame.width / frame.height : PLAIN_SHAPE;

    return Math.min(WIDEST_SHAPE, Math.max(NARROWEST_SHAPE, own));
});

// ----------[ Methods ]----------

function point(event: PointerEvent): void {
    if (event.pointerType === "touch") return;

    const room = (event.currentTarget as HTMLElement).getBoundingClientRect();

    pointedAt.value = {
        x: within((event.clientX - room.left) / room.width),
        y: within((event.clientY - room.top) / room.height),
    };
}

function unpoint(): void {
    pointedAt.value = null;
}

function within(share: number): number {
    return Math.min(1, Math.max(0, share));
}
</script>

<template>
    <Link
        :href="screen.href"
        :title="screen.title"
        class="flex shrink-0 flex-col gap-1 rounded-field focus-visible:outline-2 focus-visible:outline-focus"
        data-screen-preview
    >
        <span
            class="block h-50 overflow-hidden rounded-field border border-border-1 bg-bg-3 max-sm:h-40"
            :style="{ aspectRatio: shape }"
            data-screen-room
            @pointerenter="point"
            @pointermove="point"
            @pointerleave="unpoint"
        >
            <template v-if="screen.frame">
                <ScreenFrame :frame="screen.frame" :pointed-at="pointedAt" is-lazy is-contained is-covering />
            </template>
            <template v-else>
                <span class="flex h-full items-center justify-center p-2 text-center text-small text-text-3">
                    {{ screen.line }}
                </span>
            </template>
        </span>
        <span class="w-0 min-w-full truncate text-small text-text-2">{{ screen.title }}</span>
    </Link>
</template>
