<script setup lang="ts">
import type { ServiceGroup, ServiceLogData, ServiceListItemData, ServicesPageData } from "@generated/types/settings";
import { router } from "@inertiajs/vue3";
import { computed, onMounted, onScopeDispose, ref, watch } from "vue";
import { service as serviceRoute, serviceGroup } from "@generated/routes/settings";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import TableSkeleton from "./TableSkeleton.vue";
import Tab from "@components/tabs/Tab.vue";
import TabPanel from "@components/tabs/TabPanel.vue";
import Tabs from "@components/tabs/Tabs.vue";
import { timeOfDayToTheSecond } from "@shared/format";
import ServiceLogPanel from "./ServiceLogPanel.vue";
import ServiceItems from "./ServiceItems.vue";
import UpdaterSilentNote from "./UpdaterSilentNote.vue";
import ReaderHeader from "./ReaderHeader.vue";
import MachineUsageSummary from "./MachineUsageSummary.vue";

const props = defineProps<{
    reports: Partial<Record<ServiceGroup, ServicesPageData>>;
    engineItems: ServiceListItemData[];
    isUpdating: boolean;
    lastObserved: string | null;
    requestedGroup: ServiceGroup;
    requestedService?: string;
    serviceLog?: ServiceLogData | null;
}>();
const emit = defineEmits<{ refresh: [] }>();
const groups = [
    { key: "engine", label: "Engine" },
    { key: "agents", label: "Agent containers" },
] as const;
const selectedGroup = ref<ServiceGroup>(props.requestedGroup);
const opened = ref(props.requestedService);
const failed = ref(false);
let cancelRead: (() => void) | undefined;

const log = computed(() => {
    if (opened.value !== props.requestedService || selectedGroup.value !== props.requestedGroup) return null;

    return props.serviceLog ?? null;
});

const report = computed(() => props.reports[selectedGroup.value]);
const machine = computed(() => props.reports.engine?.machine);
const items = computed(() => selectedGroup.value === "engine" ? props.engineItems : report.value?.items ?? []);
const isReported = computed(() => report.value?.isAvailable === true);
const logItem = computed(() => items.value.find((item) => item.name === opened.value));

function chooseGroup(group: string): void {
    selectedGroup.value = group === "agents" ? "agents" : "engine";
    close();
}

function close(): void {
    cancelRead?.();
    opened.value = undefined;
    failed.value = false;
    router.visit(serviceGroup.url(selectedGroup.value), {
        only: ["service", "serviceGroup"],
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function fail(): false {
    failed.value = true;

    return false;
}

function open(name: string): void {
    cancelRead?.();
    opened.value = name;
    failed.value = false;
    router.visit(serviceRoute.url({ group: selectedGroup.value, service: name }), {
        only: ["service", "serviceGroup", "serviceLog"],
        preserveErrors: true,
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onCancelToken: (token) => (cancelRead = token.cancel),
        onFinish: () => (cancelRead = undefined),
        onHttpException: fail,
        onNetworkError: fail,
    });
}

watch(() => [props.requestedGroup, props.requestedService] as const, ([group, name]) => {
    selectedGroup.value = group;
    opened.value = name;
});
onMounted(() => {
    if (opened.value && props.serviceLog === undefined) open(opened.value);
});
onScopeDispose(() => cancelRead?.());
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
        <MachineUsageSummary v-if="machine" :machine="machine" />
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
                                :class="{ 'hidden md:block': opened !== undefined }">
                                <template v-if="report === undefined">
                                    <TableSkeleton
                                        :count="6"
                                        label="Reading services"
                                        columns="minmax(0, 1fr) 112px"
                                        wide-columns="minmax(0, 1fr) 112px 64px 96px 88px 96px 72px"
                                        :compact-count="2"
                                        :widths="['62%', '50%', '52%', '54%', '62%', '56%', '33%']"
                                    />
                                </template>
                                <template v-else>
                                    <template v-if="!isReported && group.key === 'engine'">
                                        <UpdaterSilentNote :last-observed="lastObserved" />
                                    </template>
                                    <template v-if="items.length">
                                        <ServiceItems :group="group.key" :items="items" :is-reported="isReported"
                                            :is-updating="group.key === 'engine' && isUpdating" :selected="opened"
                                            @open="open($event.name)" />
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
                            <template v-if="opened !== undefined">
                                <ServiceLogPanel :name="opened" :service="logItem" :group="group.key" :log="log" :failed="failed"
                                    :is-reported="isReported" :is-updating="group.key === 'engine' && isUpdating"
                                    @close="close" @retry="open(opened)" />
                            </template>
                        </template>
                    </TabPanel>
                </template>
            </template>
        </Tabs>
    </section>
</template>
