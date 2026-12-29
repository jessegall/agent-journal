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
}>();

// ----------[ State ]----------

const visit = ref(0);

// ----------[ Composables ]----------

const room = useElementSize(useTemplateRef<HTMLElement>("box"));

// ----------[ Computed ]----------

const src = computed(() => {
    const { address } = props.frame;

    return visit.value === 0 ? address : `${address}${address.includes("?") ? "&" : "?"}visit=${visit.value}`;
});

/** How much a screen with a size of its own is made smaller to fit the room it has. */
const scale = computed(() => {
    const width = room.width.value;

    return props.frame.height === null || width === 0 ? 1 : Math.min(1, width / props.frame.width);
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
    <div ref="box" class="w-full min-w-0" :class="frame.height === null ? 'flex min-h-0 flex-1 justify-center' : ''">
        <div
            class="overflow-hidden"
            :class="frame.height === null ? 'flex max-w-full min-h-0' : 'mx-auto'"
            :style="
                frame.height === null
                    ? undefined
                    : { width: `${frame.width * scale}px`, height: `${frame.height * scale}px` }
            "
        >
            <iframe
                :key="src"
                sandbox=""
                referrerpolicy="no-referrer"
                :src="src"
                :title="frame.title"
                :width="frame.width"
                :height="frame.height === null ? undefined : frame.height"
                class="block shrink-0 origin-top-left border border-border-1 bg-white"
                :class="{ 'h-full max-w-full': frame.height === null }"
                :style="scale === 1 ? undefined : { transform: `scale(${scale})` }"
                data-screen-frame
            />
        </div>
    </div>
</template>
