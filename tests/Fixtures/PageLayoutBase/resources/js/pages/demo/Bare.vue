<script setup lang="ts">
defineProps<BarePage & { extra?: string }>();
</script>

<template>
    <SetupStepLayout :cursor="cursor" :layout="layout" />
</template>
