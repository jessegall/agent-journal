<script setup lang="ts">
import LogBodySection from "./LogBodySection.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import Button from "@components/button/Button.vue";
import JsonView from "@components/Text/JsonView.vue";
import MaskedMark from "@components/Text/MaskedMark.vue";
import Tabs from "@components/tabs/Tabs.vue";
import type { RequestLogEntryData } from "@generated/types/settings";
import { computed, ref } from "vue";
import { count, milliseconds, timeOfDayToTheSecond } from "@shared/format";
import { actorLabel, statusTone } from "./requestLog";
import { useCopy } from "@shared/clipboard";

const { copy: copyText } = useCopy();

/**
 * One request opened beside the log: its method, path, status and time, then its headers, payload, response and
 * timing in tabs, each block with Copy. Masked values keep their mark when copied.
 */
const props = defineProps<{ entry: RequestLogEntryData; slowMs: number }>();
const emit = defineEmits<{ close: [] }>();

const TABS = [
    { key: "headers", label: "Headers" },
    { key: "payload", label: "Payload" },
    { key: "response", label: "Response" },
    { key: "timing", label: "Timing" },
];

const tab = ref("headers");
const row = computed(() => props.entry.row);
const slowBy = computed(() => row.value.durationMs - props.slowMs);

function copyWhole(): void {
    void copyText(JSON.stringify(props.entry, null, 2));
}
</script>

<template>
    <aside class="flex min-h-0 w-full flex-col overflow-y-auto border-l border-line md:w-[470px]" data-request-detail>
        <header class="sticky top-0 z-10 flex flex-col gap-1 border-b border-line bg-bg px-3 py-2">
            <div class="flex items-center gap-2">
                <b class="min-w-0 flex-1 font-mono font-medium break-all">{{ row.method }} {{ row.path }}</b>
                <Button variant="word" size="sm" @click="copyWhole">Copy request</Button>
                <Button variant="word" size="sm" @click="emit('close')">Close</Button>
            </div>
            <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-text-2">
                <span :class="['rounded border px-1.5 font-semibold', statusTone(row.status)]">{{ row.status }}</span>
                <span>{{ milliseconds(row.durationMs) }}</span>
                <span class="font-mono">{{ timeOfDayToTheSecond(row.createdAt) }}</span>
                <span>{{ actorLabel(row) }}</span>
            </div>
            <template v-if="row.routeName">
                <small class="font-mono text-badge text-text-3">route {{ row.routeName }}</small>
            </template>
        </header>
        <Tabs v-model="tab" :tabs="TABS" label="Request" variant="filters">
            <template #headers>
                <FactList headers class="m-3">
                    <template v-for="header in entry.requestHeaders" :key="header.name">
                        <FactItem :term="header.name" header>
                            <template v-if="header.isMasked"><MaskedMark /></template>
                            <template v-else>{{ header.value }}</template>
                        </FactItem>
                    </template>
                </FactList>
            </template>
            <template #payload>
                <LogBodySection :body="entry.requestBody" :cut="entry.isRequestBodyCut">
                    <template #empty>This request carried no payload.</template>
                    <template #note>Only the beginning was saved because the body exceeded the size limit.</template>
                    <template #default="{ text }">
                        <JsonView heading="Payload" :text="text" :masked-mark="entry.maskedMark" />
                    </template>
                </LogBodySection>
            </template>
            <template #response>
                <LogBodySection :body="entry.responseBody" :cut="entry.isResponseBodyCut">
                    <template #empty>
                            Only a JSON answer is kept; this one was {{ entry.responseContentType ?? "empty" }}.
                        </template>
                    <template #note>Only the beginning was saved because the body exceeded the size limit.</template>
                    <template #default="{ text }">
                        <JsonView :heading="`Response · ${row.status}`" :text="text" :masked-mark="entry.maskedMark" />
                    </template>
                </LogBodySection>
            </template>
            <template #timing>
                <FactList compact fixed-terms class="p-3">
                    <FactItem term="Received"><span class="font-mono">{{ timeOfDayToTheSecond(row.createdAt) }}</span></FactItem>
                    <FactItem term="Duration">{{ milliseconds(row.durationMs) }}</FactItem>
                    <FactItem term="Queries run">{{ entry.queriesRun }}</FactItem>
                    <FactItem term="Models loaded">{{ entry.modelsLoaded }}</FactItem>
                </FactList>
                <template v-if="slowBy > 0">
                    <p class="px-3 text-badge font-medium text-warn">Slow: {{ milliseconds(slowBy) }} over the slow mark</p>
                </template>
            </template>
        </Tabs>
    </aside>
</template>
