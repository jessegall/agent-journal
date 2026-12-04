<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed, onUnmounted, reactive, ref, watch } from "vue";
import Button from "@components/button/Button.vue";
import Input from "@components/form/Input.vue";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import ListRow from "@components/list/ListRow.vue";
import Select from "@components/form/Select.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import SettingRow from "@components/display/SettingRow.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Toggle from "@components/form/Toggle.vue";
import { useListQuery } from "@shared/useListQuery";
import type { ListPageRowData, SettingRowView, SettingsGroupView, SettingsPage } from "@shared/CoreTypes";
import { useAppContext } from "@shared/appContext";
import { load, settingsServices } from "@shared/loaders";
import type { ServiceGroup, ServiceRowData, ServicesPageData } from "@generated/types/settings";
import { SERVICES_SECTION, serviceState, updateProgress } from "../../settings/services";
import ServicesReader from "./partials/ServicesReader.vue";
import RequestLogReader from "./partials/RequestLogReader.vue";
import ReaderHeader from "./partials/ReaderHeader.vue";

/**
 * Settings as a list and a reader: each group a row, On or Off for a switched one, and the chosen group's settings
 * beside it, its switch at its top. A setting is saved as it changes.
 */
const props = defineProps<{
    section: SettingsPage["section"];
    layout: NonNullable<SettingsPage["layout"]>;
    groups: NonNullable<SettingsPage["groups"]>;
    isSetupRequired: SettingsPage["isSetupRequired"];
    unavailableLabel: SettingsPage["unavailableLabel"];
    saveForm: SettingsPage["saveForm"];
    switchForm: SettingsPage["switchForm"];
    resetForm: SettingsPage["resetForm"];
    serviceLabels: SettingsPage["serviceLabels"];
}>();
const { visit } = useListQuery();


// The request log is no settings group: its section reads the log beside the list.
const REQUEST_LOG = "request-log";
const isRequestLog = computed(() => props.section === REQUEST_LOG);
const isServices = computed(() => props.section === SERVICES_SECTION);
// Setups is a page of its own: its row opens it instead of a section beside the list.
const SETUPS_ROW = "setups";

function open(item: ListPageRowData): void {
    if (item.key === SETUPS_ROW && item.href !== null) {
        router.visit(item.href);

        return;
    }

    visit({ section: item.key, service: null });
}
const isDiagnostic = computed(() => isRequestLog.value || isServices.value);
const page = usePage();
const { update } = useAppContext();
const isUpdating = computed(() => update.value !== undefined && updateProgress[update.value.step].step !== undefined);
const requestedService = computed(() => new URLSearchParams(page.url.split("?")[1]).get("service") ?? undefined);
const reports = reactive<Partial<Record<ServiceGroup, ServicesPageData>>>({});
const engineRows = ref<ServiceRowData[]>([]);
const lastObserved = ref<string | null>(null);
const diagnosticRow = computed(() => props.layout.rows.find(row => row.key === SERVICES_SECTION));
const serviceSummary = computed(() => {
    const counts: string[] = [];
    if (reports.engine?.isAvailable) counts.push(`${engineRows.value.length} ${props.serviceLabels.engine}`);
    if (reports.agents?.isAvailable) counts.push(`${reports.agents.rows.length} ${props.serviceLabels.agents}`);

    return counts.length ? counts.join(", ") : diagnosticRow.value?.line;
});
const serviceStatus = computed(() => {
    if (isUpdating.value) return { label: props.serviceLabels.updating, tone: "busy" } as const;
    if (!reports.engine?.isAvailable) return { label: props.serviceLabels.missing, tone: "waiting" } as const;
    const down = engineRows.value.filter((row) => serviceState(row, true, false).tone === "danger").length;
    const downLabel = `${down} ${props.serviceLabels.down}`;

    return down > 0
        ? { label: downLabel, tone: "danger" } as const
        : { label: props.serviceLabels.running, tone: "good" } as const;
});
let reading = false;
let active = true;

async function readServices(): Promise<void> {
    if (reading || !active) return;

    reading = true;
    for (const group of ["engine", "agents"] as const) {
        const answer = await load(settingsServices, { group }).catch(() => undefined);
        if (!active) return;
        const report = answer?.status === "ok" ? answer.value : { group, isAvailable: false, observedAt: null, rows: [] };
        reports[group] = report;
        if (group === "engine" && report.isAvailable) {
            engineRows.value = report.rows;
            lastObserved.value = report.observedAt;
        }
    }
    reading = false;
}

watch([isServices, () => page.props.servicesVersion], ([shown]) => {
    if (shown) void readServices();
}, { immediate: true });
onUnmounted(() => {
    active = false;
});
const chosen = computed(() =>
    isDiagnostic.value ? null : (props.groups.find((group) => group.key === props.section) ?? props.groups[0] ?? null),
);

function send(url: string, group: SettingsGroupView, values: Record<string, string>): void {
    router.post(
        url,
        { owner: group.owner, group: group.key, revision: group.revision, ...values },
        { preserveScroll: true, preserveState: true },
    );
}

function saveSetting(group: SettingsGroupView, row: SettingRowView, value: string): void {
    if (value !== row.text) send(props.saveForm.url, group, { [row.key]: value });
}

function switchGroup(group: SettingsGroupView, isOn: boolean): void {
    send(props.switchForm.url, group, { enabled: isOn ? "1" : "0" });
}
</script>

<template>
    <ListPageLayout :layout="layout" :is-reader-shown="Boolean(section)"
        :reader-width="isDiagnostic ? 'unrestricted' : 'settings'">
        <template #row="{ item, selected }">
            <ListRow :variant="item.line === null ? 'single' : 'two'" opens :selected="selected" :data-setting-group="item.key"
                @click="open(item)">
                <template #title>{{ item.label }}</template>
                <template #subline>{{ item.key === SERVICES_SECTION ? serviceSummary : item.line }}</template>
                <template v-if="item.key === SERVICES_SECTION || item.markLabel" #trail>
                    <template v-if="item.key === SERVICES_SECTION"><StateBadge v-bind="serviceStatus" /></template>
                    <template v-else><StateBadge :label="item.markLabel!" tone="quiet" /></template>
                </template>
            </ListRow>
        </template>
        <template #reader>
            <template v-if="isServices">
                <ServicesReader :reports="reports" :engine-rows="engineRows" :is-updating="isUpdating"
                    :requested-service="requestedService" :last-observed="lastObserved" @refresh="readServices" />
            </template>
            <template v-else-if="isRequestLog"><RequestLogReader /></template>
            <template v-else-if="chosen">
                <section class="space-y-3 p-4" :data-setting-reader="chosen.key">
                    <ReaderHeader :title="chosen.label" :description="chosen.description">
                        <template #actions>
                            <template v-if="chosen.isSwitched">
                                <Toggle
                                    :model-value="chosen.isOn"
                                    :label="chosen.label"
                                    @update:model-value="(isOn: boolean) => switchGroup(chosen!, isOn)"
                                />
                            </template>
                        </template>
                    </ReaderHeader>
                    <SettingGroup :label="chosen.label">
                        <template v-for="row in chosen.rows" :key="row.key">
                            <SettingRow :title="row.label" :hint="row.description ?? undefined" :data-setting="row.key">
                                <template v-if="!row.isEditable || row.text === null">
                                    <span class="text-text-2">{{ row.text ?? unavailableLabel }}</span>
                                </template>
                                <template v-else-if="row.editor === 'toggle'">
                                    <Toggle
                                        :model-value="row.text === '1'"
                                        :label="row.label"
                                        @update:model-value="
                                            (isOn: boolean) => saveSetting(chosen!, row, isOn ? '1' : '0')
                                        "
                                    />
                                </template>
                                <template v-else-if="row.editor === 'choice'">
                                    <Select
                                        :model-value="row.text"
                                        :options="row.options.map((option) => ({ value: option, label: option }))"
                                        @update:model-value="
                                            (value: string | null) => saveSetting(chosen!, row, value ?? '')
                                        "
                                    />
                                </template>
                                <template v-else>
                                    <Input
                                        :model-value="row.text"
                                        :aria-label="row.label"
                                        @change="
                                            (event: Event) =>
                                                saveSetting(chosen!, row, (event.target as HTMLInputElement).value)
                                        "
                                    />
                                </template>
                            </SettingRow>
                        </template>
                    </SettingGroup>
                    <template v-if="chosen.rows.some((row) => row.isChanged)">
                        <Button size="small" variant="ghost" data-setting-reset @click="send(resetForm.url, chosen!, {})"
                            >{{ resetForm.sendLabel }}</Button
                        >
                    </template>
                </section>
            </template>
        </template>
    </ListPageLayout>
</template>
