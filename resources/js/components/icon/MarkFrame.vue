<script setup lang="ts">
/**
 * The small frame a mark stands in beside a name: a rounded square, or a circle for a user.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        isRound?: boolean;
    }>(),
    {
        isRound: false,
    },
);
</script>

<template>
    <span
        aria-hidden="true"
        class="inline-flex size-4 shrink-0 items-center justify-center border"
        :class="isRound ? 'rounded-full border-border-3 bg-raised' : 'rounded-badge border-border-2'"
        data-mark-frame
    >
        <slot />
    </span>
</template>
