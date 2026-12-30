<script setup lang="ts">
import { computed } from "vue";
import JsonTree from "@components/display/JsonTree.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import FactItem from "@components/list/FactItem.vue";
import LogDetails from "./LogDetails.vue";
import { dateTime } from "@shared/format";
import type { SystemLogEntryPanelData } from "@/generated/types/core";

/**
 * The details of one entry of the system log, in the panel beside it: what it says, where it came from, how often it was
 * logged and when, its data as a tree and the trace of its exception.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    systemLogEntry: SystemLogEntryPanelData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const entry = computed(() => props.systemLogEntry.entry);
const exception = computed(() => entry.value.exception);
const trace = computed(() => exception.value?.trace.join("\n"));

const exceptionFacts = computed(() => {
    if (!exception.value) return [];

    const { file, line } = exception.value;

    return [
        { term: props.systemLogEntry.exceptionLabel, text: exception.value.class },
        { term: props.systemLogEntry.fileLabel, text: `${file}:${line}` },
    ];
});
</script>

<template>
    <LogDetails data-system-log-entry>
        <template #before>
            <p class="m-0 text-body wrap-anywhere text-text" v-text="entry.message" />
        </template>
        <FactItem :term="systemLogEntry.severityLabel">
            <StateBadge :label="systemLogEntry.severity" :tone="systemLogEntry.severityTone" />
        </FactItem>
        <template v-if="entry.source">
            <FactItem :term="systemLogEntry.sourceLabel">{{ entry.source }}</FactItem>
        </template>
        <FactItem :term="systemLogEntry.timesLabel">{{ entry.timesLogged }}</FactItem>
        <FactItem :term="systemLogEntry.firstLabel">{{ dateTime(entry.createdAt) }}</FactItem>
        <FactItem :term="systemLogEntry.lastLabel">{{ dateTime(entry.lastLoggedAt) }}</FactItem>
        <template v-if="entry.timesLogged > 1">
            <FactItem :term="systemLogEntry.eachTimeLabel">
                <template v-for="time in entry.loggedTimes" :key="time">
                    <span class="block">{{ dateTime(time) }}</span>
                </template>
            </FactItem>
        </template>
        <template v-for="fact in exceptionFacts" :key="fact.term">
            <FactItem :term="fact.term">
                <span class="font-mono wrap-anywhere">{{ fact.text }}</span>
            </FactItem>
        </template>
        <template #after>
            <template v-if="entry.data">
                <JsonTree :heading="systemLogEntry.dataLabel" :text="entry.data" />
            </template>
            <template v-if="trace">
                <JsonTree :heading="systemLogEntry.traceLabel" :text="trace" />
            </template>
        </template>
    </LogDetails>
</template>
