<script setup lang="ts">
defineProps<{ role?: "status" | "alert"; stacked?: boolean }>();
</script>

<template>
    <div :role="role ?? 'alert'" class="flex gap-2 text-small text-text-2" :class="stacked ? 'flex-col items-start' : 'items-center'">
        <span><slot /></span>
        <slot name="action" />
    </div>
</template>
