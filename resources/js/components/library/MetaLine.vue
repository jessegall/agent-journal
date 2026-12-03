<script setup lang="ts">
defineProps<{ size?: "small" | "inherit" }>();
</script>

<template>
    <span class="flex flex-wrap gap-x-2 text-text-3" :class="{ 'text-small': size !== 'inherit' }"><slot /></span>
</template>
