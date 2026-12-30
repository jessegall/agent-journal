<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import ProcessProgressBar from "@components/feedback/ProcessProgressBar.vue";
import { runTime } from "@shared/format";
import { useProcessProgress } from "@shared/processProgress";
import { translate } from "@shared/translate";
import type { ProcessProgressData, StateTone } from "@/generated/types/core";

/**
 * The one value on the line of a card in even figures: its words, or how long its record ran, counted from its start
 * while it runs; quiet, unless it says that the record is busy, waits for you or failed. A process that prints how far it
 * is shows a bar. Shown whole, more can stand behind it.
 */

// ----------[ Types ]----------

type RunValue = {
    text?: string | null;
    phrase: string | null;
    elapsedMs: number | null;
    runningSince: string | null;
    tone: StateTone;
    progress: ProcessProgressData | null;
    processId: string | null;
};

// ----------[ Setup ]----------

const props = defineProps<{
    value: RunValue;
    isWhole?: boolean;
}>();

const slots = defineSlots<{
    default?: () => unknown;
}>();

const SECOND = 1000;

const COLOURS: Partial<Record<StateTone, string>> = {
    busy: "text-tone-work",
    waiting: "text-tone-warn",
    danger: "text-danger",
};

// ----------[ State ]----------

const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;

// ----------[ Composables ]----------

const progress = useProcessProgress(
    () => props.value.processId ?? null,
    () => props.value.progress ?? null,
);

// ----------[ Computed ]----------

const shown = computed(() => props.value.text ?? wordedTime(runTime(elapsedMs())));
const shownNarrow = computed(() => props.value.text ?? wordedTime(runTime(elapsedMs(), false)));

const progressNote = computed(() => {
    const step = progress.value?.step ?? 1;
    const time = runTime(elapsedMs());

    return step === 1 ? time : `${translate("core.frontend.process.step", { step })} · ${time}`;
});

// ----------[ Watchers ]----------

watch(() => props.value.runningSince, restart, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => clearInterval(timer));

// ----------[ Methods ]----------

function restart(): void {
    clearInterval(timer);
    tick();

    if (props.value.runningSince) timer = setInterval(tick, SECOND);
}

function tick(): void {
    now.value = Date.now();
}

function wordedTime(time: string): string {
    return props.value.phrase?.replace(":time", time) ?? time;
}

function elapsedMs(): number {
    if (props.value.runningSince) return Math.max(0, now.value - Date.parse(props.value.runningSince));

    return props.value.elapsedMs ?? 0;
}
</script>

<template>
    <span class="shrink-0 text-small tabular-nums" :class="COLOURS[value.tone] ?? 'text-text-3'" data-record-card-value>
        <template v-if="progress">
            <ProcessProgressBar :progress="progress" :note="progressNote" :is-whole="isWhole">
                <slot />
            </ProcessProgressBar>
        </template>
        <template v-else-if="isWhole || shown === shownNarrow">{{ shown }}</template>
        <template v-else>
            <span class="@max-[480px]:hidden">{{ shown }}</span>
            <span class="hidden @max-[480px]:inline" data-record-card-value-narrow>{{ shownNarrow }}</span>
        </template>
        <template v-if="slots.default && !progress">
            <span class="text-text-3"><slot /></span>
        </template>
    </span>
</template>
