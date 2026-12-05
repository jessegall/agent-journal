<script setup lang="ts" generic="Item">
/**
 * A short list in one bordered box, its rows divided by a line, each row drawn by the slot.
 */
defineProps<{ items: readonly Item[]; keyOf: (item: Item) => string }>();
</script>

<template>
    <ul class="m-0 flex list-none flex-col overflow-hidden rounded-field border border-line bg-bg p-0 text-left">
        <template v-for="item in items" :key="keyOf(item)">
            <li class="border-b border-line px-3 py-2 last:border-b-0"><slot :item="item" /></li>
        </template>
    </ul>
</template>
