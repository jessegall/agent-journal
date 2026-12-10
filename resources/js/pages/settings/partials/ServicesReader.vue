<script setup lang="ts">
import type { ServiceGroup, ServiceLogData, ServicesPageData, ServiceSummaryData } from "@generated/types/settings";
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
    summary: ServiceSummaryData | null;
    report: ServicesPageData | null;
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
const groupVisit = ["service", "serviceGroup", "serviceItems"];
const opened = ref(props.requestedService);
const failed = ref(false);
let cancelRead: (() => void) | undefined;

const log = computed(() => {
    if (opened.value !== props.requestedService) return null;

    return props.serviceLog ?? null;
});

/** The report of the group the address opens: another group's report is none while its own is on its way. */
const current = computed(() => (props.report?.group === props.requestedGroup ? props.report : undefined));
const items = computed(() => (current.value === undefined ? [] : current.value.items));
const isReported = computed(() => current.value?.isAvailable === true);
const logItem = computed(() => items.value.find((item) => item.name === opened.value));

function close(): void {
    cancelRead?.();
    opened.value = undefined;
    failed.value = false;
    router.visit(serviceGroup.url(props.requestedGroup), {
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
    router.visit(serviceRoute.url({ group: props.requestedGroup, service: name }), {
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

watch(() => [props.requestedGroup, props.requestedService] as const, ([, name]) => {
    cancelRead?.();
    opened.value = name;
    failed.value = false;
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
        <MachineUsageSummary v-if="summary?.machine" :machine="summary.machine" />
        <Tabs :model-value="requestedGroup" label="Services" variant="filters" fill keeps-page-state>
            <template #tabs>
                <template v-for="group in groups" :key="group.key">
                    <Tab :value="group.key" :label="group.label" :count="summary?.[group.key].count"
                        :href="serviceGroup.url(group.key)" :only="groupVisit" />
                </template>
            </template>
            <template #panels>
                <template v-for="group in groups" :key="group.key">
                    <TabPanel :value="group.key" class="flex min-h-0 flex-1">
                        <template v-if="group.key === requestedGroup">
                            <div class="min-h-0 min-w-0 flex-1 overflow-y-auto"
                                :class="{ 'hidden md:block': opened !== undefined }">
                                <template v-if="current === undefined">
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
