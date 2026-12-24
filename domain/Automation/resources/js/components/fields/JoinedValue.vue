<script setup lang="ts">
/**
 * A value on a line of an automation, with the word that joins it to the value before it.
 */

// ----------[ Setup ]----------

defineProps<{
    joint?: string;
}>();
</script>

<template>
    <span class="inline-flex max-w-full min-w-0 items-center gap-2">
        <template v-if="joint">
            <span class="text-field text-text-3 pointer-coarse:text-empty">{{ joint }}</span>
        </template>
        <slot />
    </span>
</template>
