<script setup lang="ts">
import { useElementSize, usePreferredReducedMotion } from "@vueuse/core";
import { computed, onMounted, onUnmounted, ref, useTemplateRef } from "vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { ScreenFrameData } from "@generated/types/artifacts";

/**
 * A still screen in a frame that may do nothing; contained, it stands whole in its room or covers it, grows where it is
 * pointed at, and takes no pointer or focus. After Back or Forward the frame is put in place anew.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ScreenFrameData;
    fills?: boolean;
    isLazy?: boolean;
    isContained?: boolean;
    isCovering?: boolean;
    /** Where a contained screen is pointed at, each from 0 to 1 across its room. */
    pointedAt?: { x: number; y: number } | null;
}>();

const emit = defineEmits<{
    load: [];
}>();

const CONTAINED_SHAPE = 3 / 4;

/** How many times a screen that is pointed at grows at most. */
const MOST_GROWTH = 2.5;

// ----------[ State ]----------

const visit = ref(0);
const drawnSrc = ref<string | null>(null);

// ----------[ Composables ]----------

const room = useElementSize(useTemplateRef<HTMLElement>("box"));
const motion = usePreferredReducedMotion();

// ----------[ Computed ]----------

const height = computed(() => props.frame.height ?? (props.isContained ? props.frame.width * CONTAINED_SHAPE : null));
const isSized = computed(() => !props.fills && height.value !== null);
const isStretched = computed(() => props.fills === true);

const src = computed(() => {
    const { address } = props.frame;

    return visit.value === 0 ? address : `${address}${address.includes("?") ? "&" : "?"}visit=${visit.value}`;
});

const isLoading = computed(() => drawnSrc.value !== src.value);

const scale = computed(() => {
    const width = room.width.value;

    if (!isSized.value || width === 0) return 1;

    if (props.isCovering) return Math.max(width / props.frame.width, heightScale.value);

    return Math.min(1, width / props.frame.width, heightScale.value);
});

const heightScale = computed(() => {
    const tall = room.height.value;

    return !props.isContained || tall === 0 || height.value === null ? 1 : tall / height.value;
});

/** The move and growth of a screen that is pointed at, never past its own size. */
const zoom = computed(() => {
    const at = props.pointedAt;
    const growth = Math.min(MOST_GROWTH, 1 / scale.value);

    if (!at || height.value === null || motion.value === "reduce" || growth <= 1) return undefined;

    const x = shift(props.frame.width * scale.value * growth, room.width.value, at.x);
    const tall = height.value * scale.value * growth;
    const down = shift(tall, room.height.value, at.y);
    const y = props.isCovering ? -Math.max(0, tall - room.height.value) * at.y : down;

    return `translate(${x}px, ${y}px) scale(${growth})`;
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

/** How far a grown side moves from the middle so the part pointed at is in view. */
function shift(grown: number, space: number, at: number): number {
    return Math.max(0, grown - space) * (0.5 - at);
}

function showDrawn(): void {
    drawnSrc.value = src.value;
    emit("load");
}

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
        :class="[
            isSized ? '' : 'flex min-h-0 flex-1 justify-center',
            isContained && [
                'pointer-events-none flex h-full',
                isCovering ? 'items-start justify-center' : 'items-center',
            ],
        ]"
    >
        <div
            class="relative overflow-hidden"
            :class="[
                isSized && ['shrink-0', isCovering ? 'origin-top' : 'mx-auto'],
                !isSized && ['flex min-h-0', isStretched ? 'flex-1' : 'max-w-full'],
                isContained && 'transition-transform duration-200 ease-out',
            ]"
            :style="
                isSized && height !== null
                    ? { width: `${frame.width * scale}px`, height: `${height * scale}px`, transform: zoom }
                    : undefined
            "
            data-screen-picture
        >
            <iframe
                :key="src"
                :loading="isLazy ? 'lazy' : 'eager'"
                sandbox=""
                referrerpolicy="no-referrer"
                :src="src"
                :aria-label="frame.title"
                :width="frame.width"
                :height="isSized && height !== null ? height : undefined"
                :tabindex="isContained ? -1 : undefined"
                class="block shrink-0 origin-top-left bg-white bg-clip-padding"
                :class="[
                    isStretched ? 'h-full w-full' : 'border border-border-1',
                    { 'h-full max-w-full': height === null, 'opacity-0': isLoading },
                ]"
                :style="scale === 1 ? undefined : { transform: `scale(${scale})` }"
                data-screen-frame
                @load="showDrawn"
            />
            <template v-if="isLoading">
                <div class="absolute inset-0 grid place-items-center text-text-3" aria-busy="true" data-screen-loading>
                    <Spinner size="md" />
                </div>
            </template>
        </div>
    </div>
</template>
