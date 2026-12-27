<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { DashboardColumnData, DashboardTableBlockData } from "@generated/types/plugins";
import DashboardValueText from "./DashboardValueText.vue";

/**
 * The entries of a table where there is no room for its columns: the first value on a line of its own, and the others below
 * it, each after its label.
 */

// ----------[ Types ]----------

type Entry = DashboardTableBlockData["entries"][number];

// ----------[ Setup ]----------

const props = defineProps<{
    columns: DashboardColumnData[];
    entries: Entry[];
    hrefOf: (entry: Entry) => string | undefined;
}>();

// ----------[ Computed ]----------

const first = computed(() => props.columns[0]);
const others = computed(() => props.columns.slice(1));
</script>

<template>
    <ul class="m-0 flex list-none flex-col border-t border-line p-0" data-dashboard-table-lines>
        <template v-for="(entry, index) in entries" :key="index">
            <li class="border-b border-line">
                <component
                    :is="hrefOf(entry) === undefined ? 'div' : Link"
                    :href="hrefOf(entry)"
                    class="flex min-h-14 items-center gap-3 py-2 text-body"
                    :class="{
                        'hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus':
                            hrefOf(entry) !== undefined,
                    }"
                >
                    <span class="flex min-w-0 flex-1 flex-col gap-1">
                        <template v-if="first">
                            <span class="truncate text-text">
                                <DashboardValueText :value="entry[first.key]" :type="first.type" />
                            </span>
                        </template>
                        <span class="flex flex-wrap gap-x-3.5 text-small text-text-3 tabular-nums">
                            <template v-for="column in others" :key="column.key">
                                <span class="flex gap-1">
                                    {{ column.label }}
                                    <DashboardValueText :value="entry[column.key]" :type="column.type" />
                                </span>
                            </template>
                        </span>
                    </span>
                    <template v-if="hrefOf(entry) !== undefined">
                        <Icon name="chevron" :size="14" class="flex-none text-text-3" />
                    </template>
                </component>
            </li>
        </template>
    </ul>
</template>
