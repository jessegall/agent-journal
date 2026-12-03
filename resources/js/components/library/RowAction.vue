<script setup lang="ts">
defineProps<{ expanded?: boolean; marked?: boolean; appearance?: "row" | "card" | "step" | "log" | "heading"; danger?: boolean }>();
</script>

<template>
    <button type="button" :aria-expanded="expanded" class="inline-flex cursor-pointer items-center gap-2 rounded-control text-left focus-visible:outline-2 focus-visible:outline-focus disabled:opacity-45" :class="[{ row: 'w-full px-3 py-1.5 hover:bg-hover', card: 'w-full rounded-field border border-border-2 px-2.5 py-1.5 hover:bg-hover', step: 'text-small', log: 'text-meta', heading: 'text-badge uppercase' }[appearance ?? 'row'], danger ? 'text-danger' : marked ? 'text-text' : 'text-text-3']"><slot /></button>
</template>
