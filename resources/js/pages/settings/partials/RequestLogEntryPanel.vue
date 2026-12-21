<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import JsonTree from "@components/display/JsonTree.vue";
import FactItem from "@components/list/FactItem.vue";
import LogDetails from "./LogDetails.vue";
import { dateTime, duration } from "@shared/format";
import type { RequestLogEntryPanelData } from "@/generated/types/core";

/**
 * The details of one request the journal served, in the panel beside the request log: its method, path, status, time
 * taken and when it was served, in the viewer's own time, and then what was sent and answered, with the headers of both.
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
    <LogDetails data-request-log-entry>
        <FactItem :term="requestLogEntry.actorLabel">
            <template v-if="requestLogEntry.actor">
                <Link
                    :href="requestLogEntry.actor.href"
                    class="text-text hover:underline focus-visible:outline-2 focus-visible:outline-focus"
                >
                    {{ requestLogEntry.actor.name }}
                </Link>
                <span>· {{ requestLogEntry.actor.kind }}</span>
            </template>
            <template v-else>{{ requestLogEntry.noActor }}</template>
        </FactItem>
        <FactItem :term="requestLogEntry.methodLabel">{{ requestLogEntry.entry.method }}</FactItem>
        <FactItem :term="requestLogEntry.pathLabel">
            <span class="font-mono break-all">{{ requestLogEntry.entry.path }}</span>
        </FactItem>
        <FactItem :term="requestLogEntry.statusLabel">{{ requestLogEntry.entry.status }}</FactItem>
        <FactItem :term="requestLogEntry.durationLabel">{{ duration(requestLogEntry.entry.durationMs) }}</FactItem>
        <FactItem :term="requestLogEntry.timeLabel">{{ dateTime(requestLogEntry.entry.createdAt) }}</FactItem>
        <template #after>
            <template v-for="content in requestLogEntry.contents" :key="content.heading">
                <JsonTree :heading="content.heading" :text="content.text" />
            </template>
        </template>
    </LogDetails>
</template>
