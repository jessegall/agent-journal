<script setup lang="ts">
import Button from "@library/Button";
import JsonView from "@library/JsonView";
import MaskedMark from "@library/MaskedMark";
import Tabs from "@library/Tabs";
import type { RequestLogEntryData } from "@generated/types/settings";
import { computed, ref } from "vue";
import { count, milliseconds, timeOfDayToTheSecond } from "@library/format";
import { actorLabel, statusTone } from "./requestLog";
import { useCopy } from "@library/clipboard";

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
        <Tabs v-model="tab" :tabs="TABS" label="Request" variant="inline">
            <template #headers>
                <dl class="m-3 divide-y divide-line rounded-lg border border-line font-mono text-badge">
                    <template v-for="header in entry.requestHeaders" :key="header.name">
                        <div class="flex flex-col gap-0.5 px-2.5 py-1.5 md:flex-row md:gap-3">
                            <dt class="text-text-3 md:w-40 md:flex-none">{{ header.name }}</dt>
                            <dd class="break-all">
                                <template v-if="header.isMasked"><MaskedMark /></template>
                                <template v-else>{{ header.value }}</template>
                            </dd>
                        </div>
                    </template>
                </dl>
            </template>
            <template #payload>
                <div class="space-y-2 p-3">
                    <template v-if="entry.requestBody === null">
                        <p class="text-xs text-text-3">This request carried no payload.</p>
                    </template>
                    <template v-else>
                        <JsonView heading="Payload" :text="entry.requestBody" :masked-mark="entry.maskedMark" />
                    </template>
                    <template v-if="entry.isRequestBodyCut">
                        <p role="note" class="text-badge text-warn">Cut where the log's body limit ends.</p>
                    </template>
                </div>
            </template>
            <template #response>
                <div class="space-y-2 p-3">
                    <template v-if="entry.responseBody === null">
                        <p class="text-xs text-text-3">
                            Only a JSON answer is kept; this one was {{ entry.responseContentType ?? "empty" }}.
                        </p>
                    </template>
                    <template v-else>
                        <JsonView :heading="`Response · ${row.status}`" :text="entry.responseBody" :masked-mark="entry.maskedMark" />
                    </template>
                    <template v-if="entry.isResponseBodyCut">
                        <p role="note" class="text-badge text-warn">Cut where the log's body limit ends.</p>
                    </template>
                </div>
            </template>
            <template #timing>
                <dl class="grid grid-cols-[120px_minmax(0,1fr)] gap-x-2.5 gap-y-1.5 p-3 text-xs">
                    <dt class="text-text-3">Received</dt>
                    <dd class="font-mono">{{ timeOfDayToTheSecond(row.createdAt) }}</dd>
                    <dt class="text-text-3">Duration</dt>
                    <dd>{{ milliseconds(row.durationMs) }}</dd>
                    <dt class="text-text-3">Queries run</dt>
                    <dd>{{ entry.queriesRun }}</dd>
                    <dt class="text-text-3">Models loaded</dt>
                    <dd>{{ entry.modelsLoaded }}</dd>
                </dl>
                <template v-if="slowBy > 0">
                    <p class="px-3 text-badge font-medium text-warn">Slow: {{ milliseconds(slowBy) }} over the slow mark</p>
                </template>
            </template>
        </Tabs>
    </aside>
</template>
