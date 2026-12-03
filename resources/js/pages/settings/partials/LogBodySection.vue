<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";

defineProps<{ body: string | null; cut: boolean }>();
</script>

<template>
    <Stack class="p-3">
        <template v-if="body === null">
            <p class="text-small text-text-3"><slot name="empty" /></p>
        </template>
        <template v-else><slot :text="body" /></template>
        <template v-if="cut">
            <p role="note" class="text-badge text-warn"><slot name="note" /></p>
        </template>
    </Stack>
</template>
