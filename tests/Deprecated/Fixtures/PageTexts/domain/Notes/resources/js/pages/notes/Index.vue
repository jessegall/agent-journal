<script setup lang="ts">
defineProps<{ layout: object }>();
</script>

<template>
    <ListPageLayout :layout="layout">
        <template #reader><EmptyState title="Nothing chosen yet" /></template>
    </ListPageLayout>
</template>
