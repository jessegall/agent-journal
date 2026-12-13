<script setup lang="ts">
/** A small static label. Faint swaps the stronger border and text for the hairline and muted text. */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        variant?: "default" | "faint" | "danger" | "filled";
    }>(),
    {
        variant: "default",
    },
);
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-badge border px-1.5 text-badge leading-[17px]"
        :class="
            {
                faint: 'border-line text-text-3',
                default: 'border-border-2 text-text-2',
                filled: 'h-5.5 border-transparent bg-chip px-2 text-text-2',
                danger: 'border-danger/40 bg-danger/8 text-danger',
            }[variant]
        "
    >
        <slot />
    </span>
</template>
