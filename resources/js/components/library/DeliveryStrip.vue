<script setup lang="ts">
defineProps<{ alignEnd?: boolean }>();
</script>

<template>
    <span class="flex flex-wrap items-center justify-end gap-x-1.5 text-right text-meta leading-[15px] text-text-4" :class="{ 'self-end': alignEnd }"><slot /></span>
</template>
