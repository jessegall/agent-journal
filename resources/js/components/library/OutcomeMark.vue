<script setup lang="ts">
defineProps<{ tone: "success" | "danger" | "quiet" }>();
</script>

<template>
    <span aria-hidden="true" class="flex size-10 items-center justify-center rounded-full text-lg font-semibold" :class="{ success: 'bg-brand-dim text-brand-text', danger: 'bg-danger/10 text-danger', quiet: 'bg-chip text-text-3' }[tone]"><slot /></span>
</template>
