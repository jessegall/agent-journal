<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from "vue";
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

// ----------[ Computed ]----------

const src = computed(() => (visit.value === 0 ? props.frame.address : `${props.frame.address}?visit=${visit.value}`));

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
    <iframe
        :key="src"
        sandbox=""
        referrerpolicy="no-referrer"
        :src="src"
        :title="frame.title"
        :width="frame.width"
        :height="frame.height === null ? undefined : frame.height"
        class="block max-w-full shrink-0 border border-border-1 bg-white"
        :class="{ 'h-full': frame.height === null }"
        data-screen-frame
    />
</template>
