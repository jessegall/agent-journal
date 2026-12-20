<script setup lang="ts">
import CountBadge from "@components/display/CountBadge.vue";

/**
 * How many messages of a chat you have not read; nothing when you have read them all.
 */

// ----------[ Setup ]----------

defineProps<{
    count: number;
}>();
</script>

<template>
    <CountBadge :count="count" data-unread-badge />
</template>
