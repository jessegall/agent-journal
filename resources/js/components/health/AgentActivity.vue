<script setup lang="ts">
import { computed } from "vue";
import DataTable from "@components/display/DataTable.vue";
import type { DataTableColumn } from "@components/display/DataTableCells.vue";
import PageScroll from "@components/list/PageScroll.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import { translate } from "@shared/translate";
import { useAgentActivityRows } from "./useAgentActivityRows";
import type { AgentActivityData, AgentActivityRowData } from "@/generated/types/core";

/**
 * The table of what each agent does: the commands it started in the last whole minute, the busiest first.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    activity: AgentActivityData;
    subject: string;
}>();

const COLUMNS: DataTableColumn[] = [
    { key: "agent", label: translate("core.frontend.pages.settings.health.activity_agent") },
    { key: "starts", label: translate("core.frontend.pages.settings.health.activity_starts"), isNumeric: true },
];

// ----------[ Composables ]----------

const rows = useAgentActivityRows(
    () => props.activity,
    () => props.subject,
);

// ----------[ Computed ]----------

const hasRows = computed(() => rows.value.length > 0);

// ----------[ Methods ]----------

function keyOf(row: AgentActivityRowData): string {
    return row.key;
}
</script>

<template>
    <SettingsSection :title="translate('core.frontend.pages.settings.health.activity')" data-agent-activity>
        <template v-if="hasRows">
            <PageScroll data="agentActivity" only-next>
                <DataTable :columns="COLUMNS" :items="rows" :item-key="keyOf">
                    <template #cell="{ column, item }">
                        <template v-if="column.key === 'agent'">{{ item.name }}</template>
                        <template v-else>{{ item.starts ?? "—" }}</template>
                    </template>
                </DataTable>
            </PageScroll>
        </template>
        <template v-else>
            <SettingsEmpty :title="translate('core.frontend.pages.settings.health.no_activity')" />
        </template>
    </SettingsSection>
</template>
