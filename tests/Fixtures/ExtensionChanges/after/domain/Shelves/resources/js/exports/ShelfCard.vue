<script setup lang="ts">
defineProps<{
    title: string;
    shelfId: string;
}>();

defineEmits<{ open: [] }>();
</script>

<template>
    <div><slot name="footer" /></div>
</template>
