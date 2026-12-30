<script setup lang="ts">
import CodeLines from "@components/code/CodeLines.vue";

defineProps<{ code: string }>();
</script>

<template>
    <CodeLines :code="code" />
</template>
