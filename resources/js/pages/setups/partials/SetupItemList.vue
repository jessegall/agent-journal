<script setup lang="ts" generic="Item">
/**
 * The bordered list a setup step shows of what the owner has now, such as the connected projects or the signed-in
 * accounts; each item is drawn by the step's own slot.
 */
defineProps<{ items: readonly Item[]; keyOf: (item: Item) => string }>();
</script>

<template>
    <ul class="flex w-full flex-col gap-2 text-left">
        <template v-for="item in items" :key="keyOf(item)">
            <li class="rounded-field border border-line"><slot :item="item" /></li>
        </template>
    </ul>
</template>
