<script setup lang="ts">
defineProps<{ active: boolean }>();
</script>

<template>
    <span :class="{ 'chat-working-label': active }"><slot /></span>
    <template v-if="active">
        <span class="chat-working-dots" aria-hidden="true"><i /><i /><i /></span>
    </template>
</template>
