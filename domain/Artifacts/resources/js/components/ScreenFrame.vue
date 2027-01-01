<script setup lang="ts">
import { useElementSize, usePreferredReducedMotion } from "@vueuse/core";
import { computed, onMounted, onUnmounted, ref, useTemplateRef } from "vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { ScreenFrameData } from "@generated/types/artifacts";

/**
 * A still screen in a frame that may do nothing; contained, it stands whole in its room or covers it, grows where it is
 * pointed at, and takes no pointer or focus. A picture drawn at its own height takes none either, so the page scrolls
 * over it; one without a height keeps both, as it scrolls in its frame. After Back or Forward the frame is put in place
 * anew. While the screen is being drawn the waiting look stands over it, with its word unless contained.
 * Where it is pointed at is given from 0 to 1 across its room, and it never grows past its own size.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    frame: ScreenFrameData;
    fills?: boolean;
    isLazy?: boolean;
    isContained?: boolean;
    isCovering?: boolean;
    isPicture?: boolean;
    pointedAt?: { x: number; y: number } | null;
}>();

const emit = defineEmits<{
    load: [];
}>();

const CONTAINED_SHAPE = 3 / 4;
const MOST_GROWTH = 2.5;

// ----------[ State ]----------

const visit = ref(0);
const drawnSrc = ref<string | null>(null);

// ----------[ Composables ]----------

const room = useElementSize(useTemplateRef<HTMLElement>("box"));
const motion = usePreferredReducedMotion();

// ----------[ Computed ]----------

const height = computed(() => {
    const whenContained = props.isContained ? props.frame.width * CONTAINED_SHAPE : null;

    return props.frame.height ?? whenContained;
});

const isSized = computed(() => !props.fills && height.value !== null);
const isStretched = computed(() => props.fills === true);
const takesNothing = computed(() => props.isContained || (props.isPicture && isSized.value));

const src = computed(() => {
    const { address } = props.frame;

    if (visit.value === 0) return address;

    const join = address.includes("?") ? "&" : "?";

    return `${address}${join}visit=${visit.value}`;
});

const isDrawing = computed(() => Boolean(props.frame.waitingLine));
const isLoading = computed(() => isDrawing.value || drawnSrc.value !== src.value);
const word = computed(() => (props.isContained ? null : props.frame.waitingLine));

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

const zoom = computed(() => {
    const at = props.pointedAt;
    const growth = Math.min(MOST_GROWTH, 1 / scale.value);

    const isStill = motion.value === "reduce" || isDrawing.value;

    if (!at || height.value === null || isStill || growth <= 1) return undefined;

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
            takesNothing && 'pointer-events-none',
            isContained && ['flex h-full', isCovering ? 'items-start justify-center' : 'items-center'],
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
                :tabindex="takesNothing ? -1 : undefined"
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
                <div
                    class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-small text-text-3"
                    aria-busy="true"
                    data-screen-loading
                >
                    <Spinner size="md" />
                    <template v-if="word">
                        <span>{{ word }}</span>
                    </template>
                </div>
            </template>
        </div>
    </div>
</template>
