<script setup lang="ts">
defineProps<BarePage & { extra?: string }>();
</script>

<template>
    <ListPageLayout :layout="layout" />
</template>
