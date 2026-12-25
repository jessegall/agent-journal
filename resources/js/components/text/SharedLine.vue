<script setup lang="ts">
/**
 * The line under a name with, at its right end, who finds the record as well. Both are cut before they push each other
 * out of the row. Under the pointer the menu of the row takes the place of the words.
 */

// ----------[ Setup ]----------

defineProps<{
    sharedWith: string | null;
    hasMenu?: boolean;
}>();
</script>

<template>
    <template v-if="sharedWith">
        <span class="flex min-w-0 gap-3">
            <span class="min-w-0 flex-1 truncate"><slot /></span>
            <span
                class="max-w-1/2 flex-none truncate"
                :class="{ 'pointer-fine:group-hover/item:opacity-0': hasMenu }"
                data-shared-with
            >
                {{ sharedWith }}
            </span>
        </span>
    </template>
    <template v-else><slot /></template>
</template>
