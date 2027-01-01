<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import StartFailure from "./StartFailure.vue";
import StartList from "./StartList.vue";
import StartDrawing from "./StartDrawing.vue";
import StartSteps from "./StartSteps.vue";
import type { AgentStartsData } from "@generated/types/chat";

/**
 * The agents of a chat that get ready for the first time: one line at first, and after a few seconds what happens, the
 * drawing that the steps build and the steps themselves. Their room is kept from the line on, so nothing moves when they
 * come. A start that failed says why at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    starts: AgentStartsData;
}>();

const STEPS_AFTER_SECONDS = 4;

// ----------[ State ]----------

const isLong = ref(false);
let longTimer: number | undefined;

// ----------[ Computed ]----------

const only = computed(() => (props.starts.starts.length === 1 ? props.starts.starts[0] : null));
const failures = computed(() => props.starts.starts.filter((start) => start.failure !== null));
const isDrawn = computed(() => !only.value?.steps.some((step) => step.key === "machine"));
// The step of a machine names it already.
const wait = computed(() => (only.value?.wait?.reason === "machine" ? null : only.value?.wait));
const areStepsShown = computed(() => isLong.value || failures.value.length > 0);
const spoken = computed(() => (only.value?.status === "running" ? `${props.starts.title}. ${only.value.line}.` : ""));

// ----------[ Watchers ]----------

watch(() => props.starts, waitForSteps, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => window.clearTimeout(longTimer));

// ----------[ Methods ]----------

function waitForSteps(): void {
    if (isLong.value) return;

    const seconds = Math.max(...props.starts.starts.map((start) => start.secondsRunning));

    window.clearTimeout(longTimer);

    if (seconds >= STEPS_AFTER_SECONDS) isLong.value = true;
    else longTimer = window.setTimeout(() => (isLong.value = true), (STEPS_AFTER_SECONDS - seconds) * 1000);
}
</script>

<template>
    <section class="flex flex-col text-text" data-agent-starts>
        <p class="sr-only" role="status">{{ spoken }}</p>
        <p class="flex min-h-6 items-center gap-2 text-card font-medium">
            <template v-if="only">
                <span
                    class="flex-none"
                    :class="{ 'start-waits': only.status === 'running', 'opacity-40': only.status === 'failed' }"
                >
                    <DriverIcon :mark="only.mark" :size="14" />
                </span>
            </template>
            {{ starts.title }}
        </p>
        <div
            class="transition-opacity duration-(--duration-pop) motion-reduce:transition-none"
            :class="{ 'invisible opacity-0': !areStepsShown }"
            data-start-details
        >
            <template v-if="starts.description">
                <p class="mt-0.5 max-w-[60ch] text-body leading-[1.55] text-pretty text-text-2">
                    {{ starts.description }}
                </p>
            </template>
            <template v-if="only && isDrawn">
                <div
                    class="mt-3.5 grid max-w-140 grid-cols-[140px_minmax(0,1fr)] items-center gap-3.5 @min-[420px]:grid-cols-[168px_minmax(0,1fr)] @min-[420px]:gap-4.5 @min-[600px]:grid-cols-[212px_minmax(0,1fr)] @min-[600px]:gap-7"
                >
                    <div class="rounded-card border border-line bg-bg-2 px-3 pt-3 pb-2">
                        <StartDrawing :start="only" />
                    </div>
                    <StartSteps :steps="only.steps" />
                </div>
            </template>
            <template v-if="only && !isDrawn">
                <StartSteps class="mt-3.5" :steps="only.steps" />
            </template>
            <template v-if="wait">
                <p
                    class="mt-3 text-body text-pretty text-text-2"
                    :data-waits-for="wait.reason"
                    :data-wait-next="wait.next"
                >
                    {{ wait.line }}
                </p>
            </template>
            <template v-if="!only">
                <StartList :starts="starts.starts" />
            </template>
        </div>
        <template v-if="starts.place">
            <div class="mt-3 flex flex-wrap items-center gap-2 text-body text-text-2" data-start-place>
                <span class="min-w-0 text-pretty">{{ starts.place.line }}</span>
                <template v-if="starts.place.action">
                    <PageActionButton :action="starts.place.action" />
                </template>
            </div>
        </template>
        <template v-for="start in failures" :key="start.id">
            <template v-if="start.failure">
                <StartFailure :failure="start.failure" :with-reason="only !== null" />
            </template>
        </template>
    </section>
</template>

<style>
.start-waits {
    animation: start-breathe 2.4s ease-in-out infinite;
}
</style>
