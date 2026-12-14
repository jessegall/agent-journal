<script setup lang="ts">
/**
 * The title bar at the top of a panel beside a page.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
}>();
</script>

<template>
    <header class="border-b border-line px-4 py-3">
        <h3 class="truncate text-body font-semibold">{{ title }}</h3>
    </header>
</template>
