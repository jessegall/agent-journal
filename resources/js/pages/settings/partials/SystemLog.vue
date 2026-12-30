<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { readPropsAt } from "@shared/partialReloads";
import { computed, ref } from "vue";
import DataTable from "@components/display/DataTable.vue";
import type { DataTableColumn } from "@components/display/DataTableCells.vue";
import SearchField from "@components/form/SearchField.vue";
import FilterMenu from "@components/list/FilterMenu.vue";
import QuietLine from "@components/list/QuietLine.vue";
import SystemLogCell from "./SystemLogCell.vue";
import { addressOf } from "@shared/usePageVisit";
import type { SystemLogData, SystemLogItemData } from "@/generated/types/core";

/**
 * The System log section: what the journal logged, the newest first, with a search and a filter on severity above it; a
 * row opens its details in the panel beside the log.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    systemLog: SystemLogData;
    logEntries: SystemLogItemData[];
}>();

defineOptions({
    inheritAttrs: false,
});

const SEARCH_DELAY = 300;

/** What a search or a filter changes. */
const SEARCHED_PROPS = ["systemLog", "logEntries"];

// ----------[ State ]----------

const words = ref(props.systemLog.filters.search?.words ?? "");

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const openAddress = computed(() => page.url.split(/[?#]/, 1)[0]);

const columns = computed<DataTableColumn[]>(() => [
    { key: "severity", label: props.systemLog.severityLabel },
    { key: "message", label: props.systemLog.messageLabel, fills: true },
    { key: "times", label: props.systemLog.timesLabel, isNumeric: true },
    { key: "time", label: props.systemLog.timeLabel },
]);

// ----------[ Methods ]----------

function keyOf(item: SystemLogItemData): string {
    return item.id;
}

function hrefOf(item: SystemLogItemData): string {
    return item.href;
}

function isOpen(item: SystemLogItemData): boolean {
    return addressOf(item.href) === openAddress.value;
}

function search(searched: string): void {
    const field = props.systemLog.filters.search;

    if (!field) return;

    readPropsAt(
        field.href,
        { [field.parameter]: searched || undefined },
        { preserveScroll: true, only: SEARCHED_PROPS },
    );
}
</script>

<template>
    <section data-system-log>
        <div class="flex items-center gap-2 px-settings py-2.5">
            <SearchField
                v-model="words"
                inset
                :label="systemLog.filters.search?.label ?? ''"
                :search-delay="SEARCH_DELAY"
                class="max-w-90 min-w-0 flex-1"
                data-system-log-search
                @search="search"
            />
            <FilterMenu :filters="systemLog.filters" :only="SEARCHED_PROPS" />
        </div>
        <template v-if="logEntries.length > 0">
            <DataTable
                :columns="columns"
                :items="logEntries"
                :item-key="keyOf"
                :item-href="hrefOf"
                :is-open="isOpen"
            >
                <template #cell="{ column, item }">
                    <SystemLogCell :column="column.key" :item="item" />
                </template>
            </DataTable>
        </template>
        <template v-else>
            <QuietLine :icon="null" :text="systemLog.emptyText" class="px-settings py-3" />
        </template>
    </section>
</template>
