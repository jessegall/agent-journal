<script setup lang="ts">
/** A small static label. Faint swaps the stronger border and text for the hairline and muted text; inverse is small and dark, and light in the dark theme. */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        variant?: "default" | "faint" | "danger" | "filled" | "inverse";
    }>(),
    {
        variant: "default",
    },
);
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-badge"
        :class="
            {
                faint: 'border border-line px-1.5 text-badge leading-[17px] text-text-3',
                default: 'border border-border-2 px-1.5 text-badge leading-[17px] text-text-2',
                filled: 'h-5.5 border border-transparent bg-chip px-2 text-badge leading-[17px] text-text-2',
                danger: 'border border-danger/40 bg-danger/8 px-1.5 text-badge leading-[17px] text-danger',
                inverse: 'bg-text px-1 text-[10px] leading-[14px] font-medium text-bg',
            }[variant]
        "
    >
        <slot />
    </span>
</template>
