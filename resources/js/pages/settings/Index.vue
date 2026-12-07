<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@components/button/Button.vue";
import Input from "@components/form/Input.vue";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import ListItem from "@components/list/ListItem.vue";
import Select from "@components/form/Select.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingItem from "@components/display/SettingItem.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Toggle from "@components/form/Toggle.vue";
import type { ListPageItemData, SettingItemView, SettingsGroupView, SettingsPage } from "@shared/CoreTypes";
import { useAppContext } from "@shared/appContext";
import type { ServiceGroup, ServicesPageData } from "@generated/types/settings";
import { SERVICES_SECTION, serviceState, updateProgress } from "../../settings/services";
import ServicesReader from "./partials/ServicesReader.vue";
import RequestLogReader from "./partials/RequestLogReader.vue";
import SystemSection from "./partials/SystemSection.vue";
import ReaderHeader from "./partials/ReaderHeader.vue";

/**
 * Settings as a list and a reader: each group a row, On or Off for a switched one, and the chosen group's settings
 * beside it, its switch at its top. A setting is saved as it changes.
 */
const props = defineProps<{
    section: SettingsPage["section"];
    serviceGroup: SettingsPage["serviceGroup"];
    service: SettingsPage["service"];
    serviceLog?: SettingsPage["serviceLog"];
    layout: NonNullable<SettingsPage["layout"]>;
    groups: NonNullable<SettingsPage["groups"]>;
    isSetupRequired: SettingsPage["isSetupRequired"];
    unavailableLabel: SettingsPage["unavailableLabel"];
    saveForm: SettingsPage["saveForm"];
    switchForm: SettingsPage["switchForm"];
    resetForm: SettingsPage["resetForm"];
    factoryReset?: SettingsPage["factoryReset"];
    machineCapacity?: SettingsPage["machineCapacity"];
    factoryResetPending?: SettingsPage["factoryResetPending"];
    serviceLabels: SettingsPage["serviceLabels"];
    serviceReports: SettingsPage["serviceReports"];
    requestLog: SettingsPage["requestLog"];
    olderRequests?: SettingsPage["olderRequests"];
    openedRequest?: SettingsPage["openedRequest"];
    openedRequestId?: SettingsPage["openedRequestId"];
    requestLogFilters: SettingsPage["requestLogFilters"];
}>();


// The request log is no settings group: its section reads the log beside the list.
const REQUEST_LOG = "request-log";
const isRequestLog = computed(() => props.section === REQUEST_LOG);
const resourceLimits = computed(() => props.groups.find((group) => group.key === "resource_allocation"));
const isSystem = computed(() => props.section === "system");
const isServices = computed(() => props.section === SERVICES_SECTION);
/** Each section has its own address, and Setups is a page of its own: a row opens its address. */
function open(item: ListPageItemData): void {
    if (item.href !== null) {
        router.visit(item.href, { preserveState: true, preserveScroll: true });
    }
}
const isDiagnostic = computed(() => isRequestLog.value || isServices.value);
const { update } = useAppContext();
const isUpdating = computed(() => update.value !== undefined && updateProgress[update.value.step].step !== undefined);
const requestedService = computed(() => props.service || undefined);
/** Each group's report, by its group. */
function reportsByGroup(serviceReports: ServicesPageData[]): Partial<Record<ServiceGroup, ServicesPageData>> {
    const byGroup: Partial<Record<ServiceGroup, ServicesPageData>> = {};
    for (const report of serviceReports) byGroup[report.group] = report;

    return byGroup;
}

const reports = computed(() => (props.serviceReports === null ? {} : reportsByGroup(props.serviceReports)));
const engineItems = computed(() => reports.value.engine?.isAvailable ? reports.value.engine.items : []);
const lastObserved = computed(() => reports.value.engine?.isAvailable ? reports.value.engine.observedAt : null);
const diagnosticItem = computed(() => props.layout.items.find(item => item.key === SERVICES_SECTION));
const serviceSummary = computed(() => {
    const counts: string[] = [];
    if (reports.value.engine?.isAvailable) counts.push(`${engineItems.value.length} ${props.serviceLabels.engine}`);
    if (reports.value.agents?.isAvailable) counts.push(`${reports.value.agents.items.length} ${props.serviceLabels.agents}`);

    return counts.length ? counts.join(", ") : diagnosticItem.value?.line;
});
const serviceStatus = computed(() => {
    if (isUpdating.value) return { label: props.serviceLabels.updating, tone: "busy" } as const;
    if (!reports.value.engine?.isAvailable) return { label: props.serviceLabels.missing, tone: "waiting" } as const;
    const down = engineItems.value.filter((item) => serviceState(item, true, false).tone === "danger").length;
    const downLabel = `${down} ${props.serviceLabels.down}`;

    return down > 0
        ? { label: downLabel, tone: "danger" } as const
        : { label: props.serviceLabels.running, tone: "good" } as const;
});
/** The services come with their section and Inertia keeps them current; Refresh reads them again at once. */
function readServices(): void {
    router.reload({ only: ["serviceReports"] });
}
const selected = computed(() =>
    isDiagnostic.value ? null : (props.groups.find((group) => group.key === props.section) ?? props.groups[0] ?? null),
);

function send(url: string, group: SettingsGroupView, values: Record<string, string>): void {
    router.post(
        url,
        { owner: group.owner, group: group.key, revision: group.revision, ...values },
        { preserveScroll: true, preserveState: true },
    );
}

function saveSetting(group: SettingsGroupView, item: SettingItemView, value: string): void {
    if (value !== item.text) send(props.saveForm.url, group, { [item.key]: value });
}

function switchGroup(group: SettingsGroupView, isOn: boolean): void {
    send(props.switchForm.url, group, { enabled: isOn ? "1" : "0" });
}
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(section)"
        :reader-width="isDiagnostic ? 'unrestricted' : 'settings'">
        <template #row="{ item, selected }">
            <ListItem :variant="item.line === null ? 'single' : 'two'" opens :selected="selected" :data-setting-group="item.key"
                @click="open(item)">
                <template #title>{{ item.label }}</template>
                <template #subline>{{ item.key === SERVICES_SECTION ? serviceSummary : item.line }}</template>
                <template v-if="item.key === SERVICES_SECTION || item.markLabel" #trail>
                    <template v-if="item.key === SERVICES_SECTION"><StateBadge v-bind="serviceStatus" /></template>
                    <template v-else><StateBadge :label="item.markLabel!" tone="quiet" /></template>
                </template>
            </ListItem>
        </template>
        <template #reader>
            <template v-if="isServices">
                <ServicesReader :reports="reports" :engine-items="engineItems" :is-updating="isUpdating"
                    :requested-group="serviceGroup" :requested-service="requestedService" :service-log="serviceLog" :last-observed="lastObserved" @refresh="readServices" />
            </template>
            <template v-else-if="isSystem && factoryReset"><SystemSection :labels="factoryReset" :pending-reset="factoryResetPending === true"
                :capacity="machineCapacity" :resource-limits="resourceLimits" @save-setting="saveSetting" /></template>
            <template v-else-if="isRequestLog"><RequestLogReader :request-log="requestLog" :older-requests="olderRequests" :opened-request="openedRequest" :opened-request-id="openedRequestId" :filters="requestLogFilters" /></template>
            <template v-else-if="selected">
                <section class="space-y-3 p-4" :data-setting-reader="selected.key">
                    <ReaderHeader :title="selected.label" :description="selected.description">
                        <template #actions>
                            <template v-if="selected.isSwitched">
                                <Toggle
                                    :model-value="selected.isOn"
                                    :label="selected.label"
                                    @update:model-value="(isOn: boolean) => switchGroup(selected!, isOn)"
                                />
                            </template>
                        </template>
                    </ReaderHeader>
                    <SettingGroup :label="selected.label">
                        <template v-for="row in selected.items" :key="row.key">
                            <SettingItem :title="row.label" :hint="row.description ?? undefined" :data-setting="row.key">
                                <template v-if="!row.isEditable || row.text === null">
                                    <span class="text-text-2">{{ row.text ?? unavailableLabel }}</span>
                                </template>
                                <template v-else-if="row.editor === 'toggle'">
                                    <Toggle
                                        :model-value="row.text === '1'"
                                        :label="row.label"
                                        @update:model-value="
                                            (isOn: boolean) => saveSetting(selected!, row, isOn ? '1' : '0')
                                        "
                                    />
                                </template>
                                <template v-else-if="row.editor === 'choice'">
                                    <Select
                                        :model-value="row.text"
                                        :options="row.options"
                                        @update:model-value="
                                            (value: string | null) => saveSetting(selected!, row, value ?? '')
                                        "
                                    />
                                </template>
                                <template v-else>
                                    <Input
                                        :model-value="row.text"
                                        :aria-label="row.label"
                                        @change="
                                            (event: Event) =>
                                                saveSetting(selected!, row, (event.target as HTMLInputElement).value)
                                        "
                                    />
                                </template>
                            </SettingItem>
                        </template>
                    </SettingGroup>
                    <template v-if="selected.items.some((row) => row.isChanged)">
                        <Button size="small" variant="ghost" data-setting-reset @click="send(resetForm.url, selected!, {})"
                            >{{ resetForm.sendLabel }}</Button
                        >
                    </template>
                </section>
            </template>
        </template>
    </ListPageLayout>
</template>
