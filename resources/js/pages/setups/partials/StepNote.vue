<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * A boxed note under a setup step's content; an action, such as Try again, sits at its right end.
 */
defineProps<{ tone?: "quiet" | "danger" }>();
</script>

<template>
    <div
        role="note"
        class="flex items-start gap-2 rounded-field border border-line p-3 text-small"
        :class="tone === 'danger' ? 'text-danger' : 'text-text-2'"
    >
        <Icon name="info" :size="14" class="mt-0.5 shrink-0" />
        <span class="min-w-0 flex-1"><slot /></span>
        <template v-if="$slots.action">
            <span class="-my-1 shrink-0"><slot name="action" /></span>
        </template>
    </div>
</template>
