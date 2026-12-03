<script setup lang="ts">
defineProps<{ label: string }>();
</script>

<template>
    <div role="region" :aria-label="label" class="flex h-[38px] flex-none items-center gap-1 border-b border-border pr-3 text-body"><slot /></div>
</template>
