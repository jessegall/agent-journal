<script setup lang="ts">
/** A fact on a card, with its label and value. */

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
