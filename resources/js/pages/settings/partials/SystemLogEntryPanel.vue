<script setup lang="ts">
import { computed } from "vue";
import JsonTree from "@components/display/JsonTree.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import { dateTime } from "@shared/format";
import type { SystemLogEntryPanelData } from "@/generated/types/core";

/**
 * The details of one entry of the system log, in the panel beside it: what it says, where it came from, how often it was
 * logged, its data as a tree and the trace of its exception.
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
    <section class="flex flex-col gap-4 px-5 py-4" data-system-log-entry>
        <p class="m-0 text-body wrap-anywhere text-text" v-text="entry.message" />
        <FactList fixed-terms>
            <FactItem :term="systemLogEntry.severityLabel">
                <StateBadge :label="systemLogEntry.severity" :tone="systemLogEntry.severityTone" />
            </FactItem>
            <template v-if="entry.source">
                <FactItem :term="systemLogEntry.sourceLabel">{{ entry.source }}</FactItem>
            </template>
            <FactItem :term="systemLogEntry.timesLabel">{{ entry.timesLogged }}</FactItem>
            <FactItem :term="systemLogEntry.firstLabel">{{ dateTime(entry.createdAt) }}</FactItem>
            <FactItem :term="systemLogEntry.lastLabel">{{ dateTime(entry.lastLoggedAt) }}</FactItem>
            <template v-for="fact in exceptionFacts" :key="fact.term">
                <FactItem :term="fact.term">
                    <span class="font-mono wrap-anywhere">{{ fact.text }}</span>
                </FactItem>
            </template>
        </FactList>
        <template v-if="entry.data">
            <JsonTree :heading="systemLogEntry.dataLabel" :text="entry.data" />
        </template>
        <template v-if="trace">
            <JsonTree :heading="systemLogEntry.traceLabel" :text="trace" />
        </template>
    </section>
</template>
