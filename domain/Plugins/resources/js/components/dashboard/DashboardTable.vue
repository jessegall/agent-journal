<script setup lang="ts">
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { DashboardColumnData, DashboardTableBlockData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { useDashboardLink } from "../../composables/dashboardLinks";
import { compareBy } from "../../composables/dashboardValues";
import { numberText } from "../../composables/findingNumbers";
import DashboardPart from "./DashboardPart.vue";
import DashboardSort from "./DashboardSort.vue";
import DashboardTableHead from "./DashboardTableHead.vue";
import DashboardTableLines from "./DashboardTableLines.vue";
import DashboardValueText from "./DashboardValueText.vue";

/**
 * Entries under named columns, twenty to a page. A column sorts by its type, and an entry may open a page.
 */

// ----------[ Types ]----------

type Entry = DashboardTableBlockData["entries"][number];

// ----------[ Setup ]----------

const props = defineProps<{
    block: DashboardTableBlockData;
}>();

const PAGE_SIZE = 20;

// ----------[ State ]----------

const sorting = ref<{ column: DashboardColumnData; isDescending: boolean } | null>(null);
const page = ref(0);

// ----------[ Composables ]----------

const linkTo = useDashboardLink();

// ----------[ Computed ]----------

const sorted = computed(() =>
    sorting.value === null
        ? props.block.entries
        : [...props.block.entries].sort(compareBy(sorting.value.column, sorting.value.isDescending)),
);

const pageCount = computed(() => Math.max(1, Math.ceil(props.block.entries.length / PAGE_SIZE)));
const openPage = computed(() => Math.min(page.value, pageCount.value - 1));
const start = computed(() => openPage.value * PAGE_SIZE);
const shown = computed(() => sorted.value.slice(start.value, start.value + PAGE_SIZE));
const hasLinks = computed(() => props.block.entries.some((entry) => hrefOf(entry) !== undefined));

const position = computed(() =>
    translate("plugins.frontend.dashboard.table_position", {
        first: numberText(start.value + 1),
        last: numberText(start.value + shown.value.length),
        total: numberText(props.block.entries.length),
    }),
);

// ----------[ Methods ]----------

function hrefOf(entry: Entry): string | undefined {
    return typeof entry.open === "string" ? linkTo(entry.open) : undefined;
}

function open(entry: Entry): void {
    const href = hrefOf(entry);

    if (href !== undefined) router.visit(href);
}

function orderOf(column: DashboardColumnData): "ascending" | "descending" | "none" {
    if (sorting.value?.column.key !== column.key) return "none";

    return sorting.value.isDescending ? "descending" : "ascending";
}

function sortBy(column: DashboardColumnData): void {
    const order = orderOf(column);
    const startsDescending = column.type === "number" || column.type === "date";

    page.value = 0;
    sorting.value = { column, isDescending: order === "none" ? startsDescending : order === "ascending" };
}
</script>

<template>
    <DashboardPart :title="block.title" :count="block.entries.length">
        <template v-if="block.isSortable && block.entries.length > 1" #end>
            <DashboardSort
                class="-mr-1.5 ml-auto flex-none @xl:hidden"
                :columns="block.columns"
                :sorted="sorting?.column ?? null"
                @sort="sortBy"
            />
        </template>
        <template v-if="block.entries.length === 0">
            <p class="m-0 py-1 text-body text-text-3" data-dashboard-no-entries>
                {{ translate("plugins.frontend.dashboard.no_entries") }}
            </p>
        </template>
        <template v-else>
            <DashboardTableLines class="@xl:hidden" :columns="block.columns" :entries="shown" :href-of="hrefOf" />
            <div class="overflow-x-auto @max-xl:hidden">
                <table class="w-full border-collapse text-body" data-dashboard-table>
                    <thead>
                        <tr class="border-b border-line">
                            <template v-for="column in block.columns" :key="column.key">
                                <DashboardTableHead
                                    :column="column"
                                    :is-sortable="block.isSortable"
                                    :order="orderOf(column)"
                                    @sort="sortBy(column)"
                                />
                            </template>
                            <template v-if="hasLinks"><td class="w-6" /></template>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="(entry, index) in shown" :key="start + index">
                            <tr
                                class="h-9 border-b border-line"
                                :class="{
                                    'cursor-pointer hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus':
                                        hrefOf(entry) !== undefined,
                                }"
                                :tabindex="hrefOf(entry) === undefined ? undefined : 0"
                                data-dashboard-entry
                                @click="open(entry)"
                                @keydown.enter="open(entry)"
                            >
                                <template v-for="column in block.columns" :key="column.key">
                                    <td
                                        class="max-w-0 truncate px-3 first:w-1/2 first:pl-0"
                                        :class="{
                                            'text-right tabular-nums': column.type === 'number',
                                            'text-right text-text-3': column.type === 'date',
                                        }"
                                    >
                                        <DashboardValueText :value="entry[column.key]" :type="column.type" />
                                    </td>
                                </template>
                                <template v-if="hasLinks">
                                    <td class="w-6 text-text-3">
                                        <template v-if="hrefOf(entry) !== undefined">
                                            <Icon name="chevron" :size="14" />
                                        </template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <template v-if="pageCount > 1">
                <div
                    class="sticky bottom-0 flex h-11 items-center justify-between bg-bg text-small text-text-3"
                    data-dashboard-table-pages
                >
                    <span class="tabular-nums">{{ position }}</span>
                    <span class="flex gap-1">
                        <IconButton
                            icon="chevron-back"
                            size="sm"
                            :label="translate('plugins.frontend.dashboard.previous')"
                            :disabled="openPage === 0"
                            @click="page = openPage - 1"
                        />
                        <IconButton
                            icon="chevron"
                            size="sm"
                            :label="translate('plugins.frontend.dashboard.next')"
                            :disabled="openPage === pageCount - 1"
                            @click="page = openPage + 1"
                        />
                    </span>
                </div>
            </template>
        </template>
    </DashboardPart>
</template>
