<script setup lang="ts">
/**
 * A keyboard shortcut: plain at the end of a menu item, boxed in the keyboard help, or in a thin line beside what it does. A decorative one is hidden from a
 * screen reader, as the name beside it says it already.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        variant?: "boxed" | "lined" | "bare";
        decorative?: boolean;
    }>(),
    {
        variant: "bare",
        decorative: false,
    },
);

const STYLES = {
    boxed: "inline-grid h-5.5 min-w-5.5 place-items-center rounded-control border border-border-2 bg-chip px-1.5 text-text-2",
    lined: "inline-grid h-4.75 place-items-center rounded-badge border border-border-2 px-1.25 text-meta text-text-3",
    bare: "text-text-3",
};
</script>

<template>
    <kbd
        :aria-hidden="decorative || undefined"
        class="font-sans text-small"
        :class="STYLES[variant]"
    >
        <slot />
    </kbd>
</template>
