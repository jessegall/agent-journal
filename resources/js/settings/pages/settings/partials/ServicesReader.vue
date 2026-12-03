<script setup lang="ts">
import type { ServiceGroup, ServiceLogData, ServiceRowData, ServicesPageData } from "@generated/types/settings";
import { computed, ref, watch } from "vue";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import Icon from "@library/Icon";
import NoteBox from "@library/NoteBox";
import SkeletonLines from "@library/SkeletonLines";
import Tab from "@library/Tab";
import TabPanel from "@library/TabPanel";
import Tabs from "@library/Tabs";
import { timeOfDayToTheSecond } from "@library/format";
import { load, settingsServiceLog } from "@library/loaders";
import { UPDATER_SERVICE } from "@/settings/services";
import ServiceLogPanel from "./ServiceLogPanel.vue";
import ServiceRows from "./ServiceRows.vue";

const props = defineProps<{
    reports: Partial<Record<ServiceGroup, ServicesPageData>>;
    engineRows: ServiceRowData[];
    isUpdating: boolean;
    lastObserved: string | null;
    requestedService?: string;
}>();
const emit = defineEmits<{ refresh: [] }>();
const groups = [
    { key: "engine", label: "Engine" },
    { key: "agents", label: "Agent containers" },
] as const;
const selectedGroup = ref<ServiceGroup>("engine");
const opened = ref<ServiceRowData>();
const log = ref<ServiceLogData | null>(null);
const failed = ref(false);
let request = 0;

const report = computed(() => props.reports[selectedGroup.value]);
const rows = computed(() => selectedGroup.value === "engine" ? props.engineRows : report.value?.rows ?? []);
const isReported = computed(() => report.value?.isAvailable === true);
const logRow = computed(() => {
    const selected = opened.value;
    return selected === undefined ? undefined : rows.value.find((row) => row.name === selected.name) ?? selected;
});

function chooseGroup(group: string): void {
    selectedGroup.value = group === "agents" ? "agents" : "engine";
    close();
}

function close(): void {
    request++;
    opened.value = undefined;
    log.value = null;
    failed.value = false;
}

async function open(row: ServiceRowData): Promise<void> {
    const reading = ++request;
    opened.value = row;
    log.value = null;
    failed.value = false;

    const answer = await load(settingsServiceLog, { group: selectedGroup.value, name: row.name }).catch(() => undefined);
    if (reading !== request) return;

    if (answer?.status === "ok") {
        log.value = answer.value;
        return;
    }
    failed.value = true;
}

watch(() => props.requestedService, (name) => {
    if (!name) return;

    chooseGroup("engine");
    const row = props.engineRows.find((candidate) => candidate.name === name);
    if (row !== undefined) void open(row);
    else if (name === UPDATER_SERVICE) void open({ name, state: "unknown", isRunning: false, detail: null });
}, { immediate: true });
</script>

<template>
    <section class="flex h-full min-h-0 flex-col" data-setting-reader="services">
        <header class="flex shrink-0 items-start gap-3 px-4 pt-4 pb-2">
            <div class="min-w-0 flex-1">
                <h2 class="text-title font-semibold">Services</h2>
                <p class="text-small text-text-2">
                    The updater reports the engine. Agent containers are read from the agent daemon.
                </p>
            </div>
            <template v-if="lastObserved">
                <span class="text-small text-text-3 tabular-nums">Reported {{ timeOfDayToTheSecond(lastObserved) }}</span>
            </template>
        </header>
        <Tabs
            :model-value="selectedGroup" label="Services" variant="filters" fill
            @update:model-value="chooseGroup"
        >
            <template #tabs>
                <template v-for="group in groups" :key="group.key">
                    <Tab :value="group.key" :label="group.label" :count="reports[group.key]?.rows.length" />
                </template>
            </template>
            <template #panels>
                <template v-for="group in groups" :key="group.key">
                    <TabPanel :value="group.key" class="flex min-h-0 flex-1">
                        <template v-if="group.key === selectedGroup">
                            <div class="min-h-0 min-w-0 flex-1 overflow-y-auto"
                                :class="{ 'hidden md:block': logRow }">
                                <template v-if="report === undefined">
                                    <SkeletonLines :count="5" label="Reading services" />
                                </template>
                                <template v-else>
                                    <template v-if="!isReported && group.key === 'engine'">
                                        <NoteBox role="status" class="m-4 bg-raised">
                                            <template #leading><Icon name="alert" :size="16" class="text-tone-warn" /></template>
                                            <div>
                                                <strong class="font-medium text-text">The updater is not reporting</strong>
                                                <p>
                                                    <template v-if="lastObserved">
                                                        The states and logs are from {{ timeOfDayToTheSecond(lastObserved) }}.
                                                    </template>
                                                    Start it on the machine with
                                                    <code class="font-mono">docker compose --profile updater up -d updater</code>.
                                                </p>
                                            </div>
                                        </NoteBox>
                                    </template>
                                    <template v-if="rows.length">
                                        <ServiceRows :group="group.key" :rows="rows" :is-reported="isReported"
                                            :is-updating="group.key === 'engine' && isUpdating" :selected="logRow?.name"
                                            @open="open" />
                                    </template>
                                    <template v-else-if="group.key === 'agents' && isReported">
                                        <EmptyState title="No agent containers" icon="term"
                                            text="Containers appear while an agent takes a turn, an account signs in or a project folder is managed." />
                                    </template>
                                    <template v-else-if="group.key === 'agents'">
                                        <EmptyState title="The agent daemon is not reporting" density="panel">
                                            <Button variant="bordered" size="sm" @click="emit('refresh')">Retry</Button>
                                        </EmptyState>
                                    </template>
                                </template>
                            </div>
                            <template v-if="logRow">
                                <ServiceLogPanel :service="logRow" :group="group.key" :log="log" :failed="failed"
                                    :is-reported="isReported" :is-updating="group.key === 'engine' && isUpdating"
                                    @close="close" @retry="open(logRow)" />
                            </template>
                        </template>
                    </TabPanel>
                </template>
            </template>
        </Tabs>
    </section>
</template>
