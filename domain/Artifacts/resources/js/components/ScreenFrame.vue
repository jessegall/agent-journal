<script setup lang="ts">
import { useElementSize } from "@vueuse/core";
import { computed, onMounted, onUnmounted, ref, useTemplateRef } from "vue";
import type { ScreenFrameData } from "@generated/types/artifacts";

/**
 * A still screen in a frame that may do nothing. After Back or Forward the frame is put in place anew, as a browser may
 * then not count it as the journal's own.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ScreenFrameData;
    fills?: boolean;
    isLazy?: boolean;
}>();

const emit = defineEmits<{
    load: [];
}>();

// ----------[ State ]----------

const visit = ref(0);

// ----------[ Composables ]----------

const room = useElementSize(useTemplateRef<HTMLElement>("box"));

// ----------[ Computed ]----------

/** Whether the screen keeps the size it was made for, which a design in full screen does not. */
const isSized = computed(() => !props.fills && props.frame.height !== null);

/** Whether a design takes the whole room, in both directions. */
const isStretched = computed(() => props.fills && props.frame.height !== null);

const src = computed(() => {
    const { address } = props.frame;

    return visit.value === 0 ? address : `${address}${address.includes("?") ? "&" : "?"}visit=${visit.value}`;
});

/** How much a screen with a size of its own is made smaller to fit the room it has. */
const scale = computed(() => {
    const width = room.width.value;

    return !isSized.value || width === 0 ? 1 : Math.min(1, width / props.frame.width);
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
    <div ref="box" class="w-full min-w-0" :class="isSized ? '' : 'flex min-h-0 flex-1 justify-center'">
        <div
            class="overflow-hidden"
            :class="isSized ? 'mx-auto' : ['flex min-h-0', isStretched ? 'flex-1' : 'max-w-full']"
            :style="
                isSized && frame.height !== null
                    ? { width: `${frame.width * scale}px`, height: `${frame.height * scale}px` }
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
                :height="isSized && frame.height !== null ? frame.height : undefined"
                class="block shrink-0 origin-top-left bg-white"
                :class="[
                    isStretched ? 'h-full w-full' : 'border border-border-1',
                    { 'h-full max-w-full': frame.height === null },
                ]"
                :style="scale === 1 ? undefined : { transform: `scale(${scale})` }"
                data-screen-frame
                @load="emit('load')"
            />
        </div>
    </div>
</template>
