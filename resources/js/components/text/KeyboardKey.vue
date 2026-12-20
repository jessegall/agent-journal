<script setup lang="ts">
/**
 * A keyboard shortcut: plain at the end of a menu item, or boxed in the keyboard help. A decorative one is hidden from a
 * screen reader, as the name beside it says it already.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        variant?: "boxed" | "bare";
        decorative?: boolean;
    }>(),
    {
        variant: "bare",
        decorative: false,
    },
);
</script>

<template>
    <kbd
        :aria-hidden="decorative || undefined"
        class="font-sans text-small"
        :class="
            variant === 'boxed'
                ? 'inline-grid h-5.5 min-w-5.5 place-items-center rounded-control border border-border-2 bg-chip px-1.5 text-text-2'
                : 'text-text-3'
        "
    >
        <slot />
    </kbd>
</template>
