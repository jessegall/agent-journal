<script setup lang="ts">
/**
 * A box drawn in red for an action that cannot be undone, such as a factory reset: its title, a line that says what
 * the action takes away, and the action itself beside them.
 */
defineProps<{ title: string; line: string }>();

defineSlots<{ action?: () => unknown }>();
</script>

<template>
    <section class="flex items-start justify-between gap-4 rounded-md border border-danger/60 bg-danger-soft p-4" data-danger-zone>
        <div class="min-w-0 space-y-1">
            <h3 class="font-medium text-danger">{{ title }}</h3>
            <p class="text-small text-text-2">{{ line }}</p>
        </div>
        <div class="shrink-0"><slot name="action" /></div>
    </section>
</template>
