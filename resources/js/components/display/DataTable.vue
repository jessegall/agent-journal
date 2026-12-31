<script setup lang="ts" generic="Item">
import { router } from "@inertiajs/vue3";
import { computed } from "vue";
import DataTableCells, { type DataTableColumn } from "./DataTableCells.vue";

/**
 * A plain table of items under a line of column labels; each cell is drawn by the `cell` slot. Given the address of
 * each item, every row opens it on a click or with Enter, takes the keyboard focus, and the open one is marked. A table
 * with a filling column that has little room puts that column on a line of its own.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    columns: DataTableColumn[];
    items: Item[];
    itemKey: (item: Item) => string;
    itemHref?: (item: Item) => string;
    isOpen?: (item: Item) => boolean;
}>();

defineSlots<{
    cell(props: { column: DataTableColumn; item: Item }): unknown;
}>();

const OPENABLE_ITEM_CLASS =
    "cursor-pointer focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus";

const PHONE_TABLE_CLASS = "@max-[760px]/table:block";

const PHONE_ITEM_CLASS =
    "@max-[760px]/table:flex @max-[760px]/table:flex-wrap @max-[760px]/table:items-center @max-[760px]/table:py-1.5";

// ----------[ Computed ]----------

const hasFilling = computed(() => props.columns.some((column) => column.fills));

// ----------[ Methods ]----------

function open(item: Item): void {
    if (props.itemHref === undefined) return;

    router.visit(props.itemHref(item), { preserveScroll: true, preserveState: true });
}

function itemClass(item: Item): string[] {
    const look = props.isOpen?.(item) ? "bg-sel" : "hover:bg-hover";

    return props.itemHref === undefined ? [look] : [look, OPENABLE_ITEM_CLASS];
}
</script>

<template>
    <div class="@container/table">
        <table class="w-full border-collapse text-body" :class="{ [PHONE_TABLE_CLASS]: hasFilling }" data-data-table>
            <thead :class="{ '@max-[760px]/table:hidden': hasFilling }">
                <tr class="border-b border-line">
                    <template v-for="column in columns" :key="column.key">
                        <th
                            scope="col"
                            class="h-8 px-3 first:pl-settings last:pr-settings text-small font-medium whitespace-nowrap text-text-3"
                            :class="[
                                column.isNumeric ? 'text-right' : 'text-left',
                                { '@max-[760px]/table:hidden': column.isExtra },
                            ]"
                        >
                            {{ column.label }}
                        </th>
                    </template>
                </tr>
            </thead>
            <tbody :class="{ [PHONE_TABLE_CLASS]: hasFilling }">
                <template v-for="item in items" :key="itemKey(item)">
                    <tr
                        class="border-b border-line"
                        :class="[itemClass(item), { [PHONE_ITEM_CLASS]: hasFilling }]"
                        :tabindex="itemHref ? 0 : undefined"
                        :aria-current="isOpen?.(item) ? 'true' : undefined"
                        data-data-table-row
                        @click="open(item)"
                        @keydown.enter="open(item)"
                    >
                        <DataTableCells v-slot="{ column }" :columns="columns">
                            <slot name="cell" :column="column" :item="item" />
                        </DataTableCells>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</template>
