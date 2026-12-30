<script setup lang="ts">
import { useElementSize } from "@vueuse/core";
import { computed, onMounted, onUnmounted, ref, useTemplateRef } from "vue";
import type { ScreenFrameData } from "@generated/types/artifacts";

/**
 * A still screen in a frame that may do nothing; contained, it is drawn small enough to fit whole into its room, takes
 * no pointer and no focus, and a screen without a height gets the shape of the room. After Back or Forward the frame is put in place anew, as a browser may
 * then not count it as the journal's own.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ScreenFrameData;
    fills?: boolean;
    isLazy?: boolean;
    isContained?: boolean;
}>();

const emit = defineEmits<{
    load: [];
}>();

/** The height a contained screen without one is drawn at, by its width. */
const CONTAINED_SHAPE = 3 / 4;

// ----------[ State ]----------

const visit = ref(0);

// ----------[ Composables ]----------

const room = useElementSize(useTemplateRef<HTMLElement>("box"));

// ----------[ Computed ]----------

const height = computed(() => props.frame.height ?? (props.isContained ? props.frame.width * CONTAINED_SHAPE : null));

/** Whether the screen keeps the size it was made for, which a design in full screen does not. */
const isSized = computed(() => !props.fills && height.value !== null);

/** Whether a design takes the whole room, in both directions. */
const isStretched = computed(() => props.fills && height.value !== null);

const src = computed(() => {
    const { address } = props.frame;

    return visit.value === 0 ? address : `${address}${address.includes("?") ? "&" : "?"}visit=${visit.value}`;
});

/** How much a screen with a size of its own is made smaller to fit the room it has. */
const scale = computed(() => {
    const width = room.width.value;

    if (!isSized.value || width === 0) return 1;

    return Math.min(1, width / props.frame.width, heightScale.value);
});

const heightScale = computed(() => {
    const tall = room.height.value;

    return !props.isContained || tall === 0 || height.value === null ? 1 : tall / height.value;
});

// ----------[ Lifecycle ]----------

onMounted(() => {
    window.addEventListener("pageshow", showAgain);
    window.addEventListener("popstate", renew);

    if (wasReachedByHistory()) renew();
});

onUnmounted(() => {
    window.removeEventListener("pageshow", showAgain);
    window.removeEventListener("popstate", renew);
});

// ----------[ Methods ]----------

function showAgain(event: PageTransitionEvent): void {
    if (event.persisted) renew();
}

function renew(): void {
    visit.value = Math.max(visit.value + 1, Date.now());
}

function wasReachedByHistory(): boolean {
    const [navigation] = performance.getEntriesByType("navigation") as PerformanceNavigationTiming[];

    return navigation?.type === "back_forward";
}
</script>

<template>
    <div
        ref="box"
        class="w-full min-w-0"
        :class="[isSized ? '' : 'flex min-h-0 flex-1 justify-center', isContained && 'pointer-events-none h-full']"
    >
        <div
            class="overflow-hidden"
            :class="isSized ? 'mx-auto' : ['flex min-h-0', isStretched ? 'flex-1' : 'max-w-full']"
            :style="
                isSized && height !== null
                    ? { width: `${frame.width * scale}px`, height: `${height * scale}px` }
                    : undefined
            "
        >
            <iframe
                :key="src"
                :loading="isLazy ? 'lazy' : 'eager'"
                sandbox=""
                referrerpolicy="no-referrer"
                :src="src"
                :title="frame.title"
                :width="frame.width"
                :height="isSized && height !== null ? height : undefined"
                :tabindex="isContained ? -1 : undefined"
                class="block shrink-0 origin-top-left bg-white"
                :class="[
                    isStretched ? 'h-full w-full' : 'border border-border-1',
                    { 'h-full max-w-full': height === null },
                ]"
                :style="scale === 1 ? undefined : { transform: `scale(${scale})` }"
                data-screen-frame
                @load="emit('load')"
            />
        </div>
    </div>
</template>
