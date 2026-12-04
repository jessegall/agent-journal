<script setup lang="ts">
/**
 * A band across the very top of the app, above the shell, for news about the whole app such as an update or a lost
 * connection: a coloured top edge, a leading mark, the headline and its detail, and what ends it on the right.
 */
defineProps<{ edge: string }>();
</script>

<template>
    <div
        class="flex h-8 shrink-0 items-center gap-2.5 border-t-2 border-b border-b-line bg-raised px-3 text-small"
        :class="edge"
        data-top-band
    >
        <slot name="lead" />
        <div role="status" class="flex min-w-0 flex-1 items-baseline gap-2.5">
            <slot />
        </div>
        <slot name="end" />
    </div>
</template>
