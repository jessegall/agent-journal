<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { useIntersectionObserver } from "@vueuse/core";
import { computed, ref, shallowRef, useTemplateRef } from "vue";
import type { ArtifactPreviewData } from "@generated/types/artifacts";
import InProgressVeil from "./InProgressVeil.vue";
import ScreenFrame from "./ScreenFrame.vue";

/**
 * One screen drawn small, as wide as its shape, with its name under it, which opens the artifact on that screen. A
 * screen that cannot be shown says why, and one an agent works on is blurred. The picture is loaded once it comes into view; a hovering pointer enlarges it.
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
const isSeen = ref(false);
const room = useTemplateRef<HTMLElement>("room");

// ----------[ Computed ]----------

const shape = computed(() => {
    const { frame } = props.screen;
    const own = frame?.height ? frame.width / frame.height : PLAIN_SHAPE;

    return Math.min(WIDEST_SHAPE, Math.max(NARROWEST_SHAPE, own));
});

// ----------[ Lifecycle ]----------

useIntersectionObserver(room, see, { rootMargin: "200px" });

// ----------[ Methods ]----------

function see(entries: IntersectionObserverEntry[]): void {
    if (entries.some((entry) => entry.isIntersecting)) isSeen.value = true;
}

function point(event: PointerEvent): void {
    if (event.pointerType === "touch") return;

    const box = (event.currentTarget as HTMLElement).getBoundingClientRect();

    pointedAt.value = {
        x: within((event.clientX - box.left) / box.width),
        y: within((event.clientY - box.top) / box.height),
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
        class="flex shrink-0 flex-col gap-1 rounded-field focus-visible:outline-2 focus-visible:outline-focus"
        data-screen-preview
    >
        <span
            ref="room"
            class="block h-50 overflow-hidden rounded-field border border-border-1 bg-bg-3 max-sm:h-40"
            :style="{ aspectRatio: shape }"
            data-screen-room
            @pointerenter="point"
            @pointermove="point"
            @pointerleave="unpoint"
        >
            <InProgressVeil class="h-full" :line="screen.inProgress">
                <template v-if="screen.frame">
                    <template v-if="isSeen">
                        <ScreenFrame :frame="screen.frame" :pointed-at="pointedAt" is-lazy is-contained is-covering />
                    </template>
                </template>
                <template v-else>
                    <span class="flex h-full items-center justify-center p-2 text-center text-small text-text-3">
                        {{ screen.line }}
                    </span>
                </template>
            </InProgressVeil>
        </span>
        <span class="w-0 min-w-full truncate text-small text-text-2">{{ screen.title }}</span>
    </Link>
</template>
