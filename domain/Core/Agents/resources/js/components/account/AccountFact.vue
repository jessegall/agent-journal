<script setup lang="ts">
/**
 * One fact of an account's card: its name at the left and its value at the right, cut off when it is long.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
}>();
</script>

<template>
    <div class="flex min-h-6 min-w-0 items-center justify-between gap-3 text-field">
        <span class="flex-none text-text-3">{{ label }}</span>
        <span class="min-w-0 truncate text-text"><slot /></span>
    </div>
</template>
