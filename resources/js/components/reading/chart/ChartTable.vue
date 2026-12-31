<script setup lang="ts">
/**
 * The numbers of a chart as a table of words, with the name of each column above it.
 */

// ----------[ Setup ]----------

defineProps<{
    head: string[];
    rows: string[][];
}>();

const CELL =
    "max-w-none border-x-0 border-t-0 border-b py-1.25 pr-0 pl-4 text-right align-top font-normal tabular-nums " +
    "first:pl-0 first:text-left @max-[480px]:pl-2.5";
</script>

<template>
    <table class="w-full border-spacing-0 text-[12.5px] text-text @max-[480px]:text-[12px]" data-chart-table>
        <thead>
            <tr>
                <template v-for="(name, at) in head" :key="at">
                    <th class="sticky top-0 border-border-2 bg-bg-2 text-[12px] text-text-3" :class="CELL">
                        {{ name }}
                    </th>
                </template>
            </tr>
        </thead>
        <tbody class="[&>tr:last-child>td]:border-b-0">
            <template v-for="(row, at) in rows" :key="at">
                <tr>
                    <template v-for="(cell, column) in row" :key="column">
                        <td class="border-line first:[overflow-wrap:anywhere]" :class="CELL">{{ cell }}</td>
                    </template>
                </tr>
            </template>
        </tbody>
    </table>
</template>
