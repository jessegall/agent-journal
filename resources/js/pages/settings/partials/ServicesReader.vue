<script setup lang="ts">
import type { ServiceGroup, ServiceLogData, ServiceListItemData, ServicesPageData } from "@generated/types/settings";
import { router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { service as serviceRoute, serviceGroup } from "@generated/routes/settings";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import TableSkeleton from "./TableSkeleton.vue";
import Tab from "@components/tabs/Tab.vue";
import TabPanel from "@components/tabs/TabPanel.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { timeOfDayToTheSecond } from "@shared/format";
import { load, settingsServiceLog } from "@shared/loaders";
import ServiceLogPanel from "./ServiceLogPanel.vue";
import ServiceItems from "./ServiceItems.vue";
import UpdaterSilentNote from "./UpdaterSilentNote.vue";
import ReaderHeader from "./ReaderHeader.vue";

const props = defineProps<{
    reports: Partial<Record<ServiceGroup, ServicesPageData>>;
    engineItems: ServiceListItemData[];
    isUpdating: boolean;
    lastObserved: string | null;
    requestedGroup: ServiceGroup;
    requestedService?: string;
}>();
const emit = defineEmits<{ refresh: [] }>();
const groups = [
    { key: "engine", label: "Engine" },
    { key: "agents", label: "Agent containers" },
] as const;
const selectedGroup = ref<ServiceGroup>(props.requestedGroup);
const opened = ref<ServiceListItemData>();
const log = ref<ServiceLogData | null>(null);
const failed = ref(false);
let request = 0;

const report = computed(() => props.reports[selectedGroup.value]);
const items = computed(() => selectedGroup.value === "engine" ? props.engineItems : report.value?.items ?? []);
const isReported = computed(() => report.value?.isAvailable === true);
const logItem = computed(() => {
    const selected = opened.value;
    return selected === undefined ? undefined : items.value.find((item) => item.name === selected.name) ?? selected;
});

/** The group shown and the service whose log is open each have their own address. */
function showAddress(url: string): void {
    router.replace({ url, preserveState: true, preserveScroll: true });
}

function chooseGroup(group: string): void {
    selectedGroup.value = group === "agents" ? "agents" : "engine";
    close();
}

function close(): void {
    request++;
    opened.value = undefined;
    log.value = null;
    failed.value = false;
    showAddress(serviceGroup.url(selectedGroup.value));
}

async function open(item: ServiceListItemData): Promise<void> {
    const reading = ++request;
    opened.value = item;
    showAddress(serviceRoute.url({ group: selectedGroup.value, service: item.name }));
    log.value = null;
    failed.value = false;

    const reply = await load(settingsServiceLog, { group: selectedGroup.value, name: item.name }).catch(() => undefined);
    if (reading !== request) return;

    if (reply?.status === "ok") {
        log.value = reply.value;
        return;
    }
    failed.value = true;
}

watch(() => props.requestedService, (name) => {
    if (!name) return;

    selectedGroup.value = props.requestedGroup;
    const item = items.value.find((candidate) => candidate.name === name);
    // A service not listed yet, such as the updater between runs, still opens its log by name.
    void open(item ?? { name, state: "unknown", isRunning: false, detail: null, role: null, health: "", startedAt: null, restarts: 0 });
}, { immediate: true });
</script>

<template>
    <section class="flex h-full min-h-0 flex-col" data-setting-reader="services">
        <ReaderHeader title="Services"
            description="The updater reports the engine. Agent containers are read from the agent daemon."
            class="px-4 pt-4 pb-2">
            <template #actions>
                <template v-if="lastObserved">
                    <span class="text-small text-text-3 tabular-nums">Reported {{ timeOfDayToTheSecond(lastObserved) }}</span>
                </template>
            </template>
        </ReaderHeader>
        <Tabs
            :model-value="selectedGroup" label="Services" variant="filters" fill
            @update:model-value="chooseGroup"
        >
            <template #tabs>
                <template v-for="group in groups" :key="group.key">
                    <Tab :value="group.key" :label="group.label" :count="reports[group.key]?.items.length" />
                </template>
            </template>
            <template #panels>
                <template v-for="group in groups" :key="group.key">
                    <TabPanel :value="group.key" class="flex min-h-0 flex-1">
                        <template v-if="group.key === selectedGroup">
                            <div class="min-h-0 min-w-0 flex-1 overflow-y-auto"
                                :class="{ 'hidden md:block': logItem }">
                                <template v-if="report === undefined">
                                    <TableSkeleton
                                        :count="6"
                                        label="Reading services"
                                        columns="minmax(0, 1fr) 112px"
                                        wide-columns="minmax(0, 1fr) 112px 88px 96px 72px"
                                        :compact-count="2"
                                        :widths="['62%', '50%', '62%', '56%', '33%']"
                                    />
                                </template>
                                <template v-else>
                                    <template v-if="!isReported && group.key === 'engine'">
                                        <UpdaterSilentNote :last-observed="lastObserved" />
                                    </template>
                                    <template v-if="items.length">
                                        <ServiceItems :group="group.key" :items="items" :is-reported="isReported"
                                            :is-updating="group.key === 'engine' && isUpdating" :selected="logItem?.name"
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
                            <template v-if="logItem">
                                <ServiceLogPanel :service="logItem" :group="group.key" :log="log" :failed="failed"
                                    :is-reported="isReported" :is-updating="group.key === 'engine' && isUpdating"
                                    @close="close" @retry="open(logItem)" />
                            </template>
                        </template>
                    </TabPanel>
                </template>
            </template>
        </Tabs>
    </section>
</template>
