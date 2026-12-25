<script setup lang="ts">
/**
 * The cells of one item of a table, one for each column; the slot draws what stands in it. A column that fills takes the
 * width the others leave, and its text is cut there with dots.
 */

// ----------[ Types ]----------

export interface DataTableColumn {
    key: string;
    label: string;
    isNumeric?: boolean;
    fills?: boolean;
}

// ----------[ Setup ]----------

defineProps<{
    columns: DataTableColumn[];
}>();

defineSlots<{
    default(props: { column: DataTableColumn }): unknown;
}>();
</script>

<template>
    <template v-for="column in columns" :key="column.key">
        <td
            class="h-8 px-3 whitespace-nowrap first:pl-4 last:pr-4 @2xl/page:first:pl-8 @2xl/page:last:pr-8"
            :class="[
                column.isNumeric ? 'text-right tabular-nums' : 'text-left',
                { 'w-full max-w-0 truncate': column.fills },
            ]"
        >
            <slot :column="column" />
        </td>
    </template>
</template>
