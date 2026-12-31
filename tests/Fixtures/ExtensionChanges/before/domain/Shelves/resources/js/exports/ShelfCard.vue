<script setup lang="ts">
defineProps<{
    title: string;
    note?: string;
}>();

defineEmits<{ open: [] }>();
</script>

<template>
    <div><slot name="footer" /></div>
</template>
