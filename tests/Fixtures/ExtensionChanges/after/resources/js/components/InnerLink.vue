<script setup lang="ts">
defineProps<{ href: string; label?: string }>();
</script>

<template>
    <a :href="href"><slot /></a>
</template>
