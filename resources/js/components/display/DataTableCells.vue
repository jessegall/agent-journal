<script setup lang="ts">
import { computed } from "vue";

/**
 * The cells of one item of a table, one for each column; the slot draws what stands in it. A column that fills takes the
 * width the others leave, and its text is cut there with dots; in a narrow table it stands on a line of its own below.
 * An extra column is left out of a narrow table.
 */

// ----------[ Types ]----------

export interface DataTableColumn {
    key: string;
    label: string;
    isNumeric?: boolean;
    fills?: boolean;
    isExtra?: boolean;
}

// ----------[ Setup ]----------

const props = defineProps<{
    columns: DataTableColumn[];
}>();

defineSlots<{
    default(props: { column: DataTableColumn }): unknown;
}>();

const FILLING_CLASS =
    "w-full max-w-0 truncate @max-[760px]/table:order-last @max-[760px]/table:max-w-full @max-[760px]/table:min-w-0 @max-[760px]/table:basis-full @max-[760px]/table:px-settings";

const PHONE_CELL_CLASS = "@max-[760px]/table:h-auto @max-[760px]/table:py-0.5 @max-[760px]/table:first:flex-1";

// ----------[ Computed ]----------

const hasFilling = computed(() => props.columns.some((column) => column.fills));
</script>

<template>
    <template v-for="column in columns" :key="column.key">
        <td
            class="h-8 px-3 whitespace-nowrap first:pl-settings last:pr-settings"
            :class="[
                column.isNumeric ? 'text-right tabular-nums' : 'text-left',
                {
                    [FILLING_CLASS]: column.fills,
                    [PHONE_CELL_CLASS]: hasFilling,
                    '@max-[760px]/table:hidden': column.isExtra,
                },
            ]"
        >
            <slot :column="column" />
        </td>
    </template>
</template>
