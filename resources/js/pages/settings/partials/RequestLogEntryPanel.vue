<script setup lang="ts">
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import { dateTime, duration } from "@shared/format";
import type { RequestLogEntryPanelData } from "@/generated/types/core";

/**
 * The details of one request the journal served, in the panel beside the request log: its method, path, status, time
 * taken and when it was served, in the viewer's own time.
 */

// ----------[ Setup ]----------

defineProps<{
    requestLogEntry: RequestLogEntryPanelData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <section class="px-5 py-4" data-request-log-entry>
        <FactList fixed-terms>
            <FactItem :term="requestLogEntry.methodLabel">{{ requestLogEntry.entry.method }}</FactItem>
            <FactItem :term="requestLogEntry.pathLabel">
                <span class="font-mono break-all">{{ requestLogEntry.entry.path }}</span>
            </FactItem>
            <FactItem :term="requestLogEntry.statusLabel">{{ requestLogEntry.entry.status }}</FactItem>
            <FactItem :term="requestLogEntry.durationLabel">{{ duration(requestLogEntry.entry.durationMs) }}</FactItem>
            <FactItem :term="requestLogEntry.timeLabel">{{ dateTime(requestLogEntry.entry.createdAt) }}</FactItem>
        </FactList>
    </section>
</template>
