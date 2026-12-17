<script setup lang="ts">
/**
 * The small frame a mark stands in beside a name: a rounded square, or a circle for a user; a dashed one stands for
 * something still to add.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        isRound?: boolean;
        isDashed?: boolean;
    }>(),
    {
        isRound: false,
        isDashed: false,
    },
);
</script>

<template>
    <span
        aria-hidden="true"
        class="inline-flex size-4 shrink-0 items-center justify-center border"
        :class="[
            isRound ? 'rounded-full border-border-3 bg-raised' : 'rounded-badge border-border-2',
            { 'border-dashed': isDashed },
        ]"
        data-mark-frame
    >
        <slot />
    </span>
</template>
