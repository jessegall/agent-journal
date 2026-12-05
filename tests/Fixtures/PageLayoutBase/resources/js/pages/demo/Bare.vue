<script setup lang="ts">
defineProps<BarePage & { extra?: string }>();
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout" />
</template>
