<script setup lang="ts" generic="Item">
/**
 * A plain table of items under a line of column labels; each cell is drawn by the `cell` slot.
 */

// ----------[ Types ]----------

export interface DataTableColumn {
    key: string;
    label: string;
    isNumeric?: boolean;
}

// ----------[ Setup ]----------

defineProps<{
    columns: DataTableColumn[];
    items: Item[];
    itemKey: (item: Item) => string;
}>();

defineSlots<{
    cell(props: { column: DataTableColumn; item: Item }): unknown;
}>();
</script>

<template>
    <table class="w-full border-collapse text-body" data-data-table>
        <tr class="border-b border-line">
            <template v-for="column in columns" :key="column.key">
                <th
                    scope="col"
                    class="h-8 px-3 text-small font-medium whitespace-nowrap text-text-3"
                    :class="column.isNumeric ? 'text-right' : 'text-left'"
                >
                    {{ column.label }}
                </th>
            </template>
        </tr>
        <template v-for="item in items" :key="itemKey(item)">
            <tr class="border-b border-line hover:bg-hover">
                <template v-for="column in columns" :key="column.key">
                    <td
                        class="h-8 px-3 whitespace-nowrap"
                        :class="column.isNumeric ? 'text-right tabular-nums' : 'text-left'"
                    >
                        <slot name="cell" :column="column" :item="item" />
                    </td>
                </template>
            </tr>
        </template>
    </table>
</template>
