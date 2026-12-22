<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { runTime } from "@shared/format";
import type { RecordCardValueData } from "@generated/types/chat";
import type { StateTone } from "@generated/types/core";

/**
 * A card's one value in even figures: its words, or how long its record ran, counted on each second while it runs; quiet,
 * unless it says that the record is busy, waits for you or failed. On a narrow card the time leaves out the seconds after a
 * minute.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    value: RecordCardValueData;
}>();

const SECOND = 1000;

const COLOURS: Partial<Record<StateTone, string>> = {
    busy: "text-tone-work",
    waiting: "text-tone-warn",
    danger: "text-danger",
};

// ----------[ State ]----------

const receivedAt = ref(Date.now());
const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;

// ----------[ Computed ]----------

const shown = computed(() => props.value.text ?? wordedTime(runTime(elapsedMs())));
const shownNarrow = computed(() => props.value.text ?? wordedTime(runTime(elapsedMs(), false)));

// ----------[ Watchers ]----------

watch(() => props.value, restart, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => clearInterval(timer));

// ----------[ Methods ]----------

function restart(): void {
    clearInterval(timer);
    receivedAt.value = Date.now();
    now.value = receivedAt.value;

    if (props.value.isCounting) timer = setInterval(tick, SECOND);
}

function tick(): void {
    now.value = Date.now();
}

function wordedTime(time: string): string {
    return props.value.phrase?.replace(":time", time) ?? time;
}

function elapsedMs(): number {
    return (props.value.elapsedMs ?? 0) + now.value - receivedAt.value;
}
</script>

<template>
    <span class="shrink-0 text-small tabular-nums" :class="COLOURS[value.tone] ?? 'text-text-3'" data-record-card-value>
        <template v-if="shown === shownNarrow">{{ shown }}</template>
        <template v-else>
            <span class="@max-[480px]:hidden">{{ shown }}</span>
            <span class="hidden @max-[480px]:inline" data-record-card-value-narrow>{{ shownNarrow }}</span>
        </template>
    </span>
</template>
