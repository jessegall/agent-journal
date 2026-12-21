<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from "vue";
import { runTime } from "@shared/format";
import type { RecordCardValueData } from "@generated/types/chat";
import type { StateTone } from "@generated/types/core";

/**
 * A card's one value in even figures: its words, or how long its record ran, counted on each second while it runs; quiet,
 * unless it says that the record waits for you or failed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    value: RecordCardValueData;
}>();

const SECOND = 1000;

const COLOURS: Partial<Record<StateTone, string>> = {
    waiting: "text-tone-warn",
    danger: "text-danger",
};

// ----------[ State ]----------

const receivedAt = ref(Date.now());
const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;

// ----------[ Computed ]----------

const shown = computed(() => props.value.text ?? wordedTime(runTime(elapsedMs(), !props.value.isCounting)));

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
    <span
        class="shrink-0 text-small tabular-nums"
        :class="COLOURS[value.tone] ?? 'text-text-3'"
        data-record-card-value
        v-text="shown"
    />
</template>
