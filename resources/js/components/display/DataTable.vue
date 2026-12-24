<script setup lang="ts" generic="Item">
import { router } from "@inertiajs/vue3";
import DataTableCells, { type DataTableColumn } from "./DataTableCells.vue";

/**
 * A plain table of items under a line of column labels; each cell is drawn by the `cell` slot. Given the address of
 * each item, every row opens it on a click or with Enter, takes the keyboard focus, and the open one is marked.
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
    <table class="w-full border-collapse text-body" data-data-table>
        <thead>
            <tr class="border-b border-line">
                <template v-for="column in columns" :key="column.key">
                    <th
                        scope="col"
                        class="h-8 px-3 first:pl-4 last:pr-4 @2xl/page:first:pl-8 @2xl/page:last:pr-8 text-small font-medium whitespace-nowrap text-text-3"
                        :class="column.isNumeric ? 'text-right' : 'text-left'"
                    >
                        {{ column.label }}
                    </th>
                </template>
            </tr>
        </thead>
        <tbody>
            <template v-for="item in items" :key="itemKey(item)">
                <tr
                    class="border-b border-line"
                    :class="itemClass(item)"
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
</template>
