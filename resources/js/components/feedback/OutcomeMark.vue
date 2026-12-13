<script setup lang="ts">
/**
 * A round mark of how something ended, 40 px (48 px when large, above a setup's last title): success in the brand's
 * colour, good in the good tone, danger, or quiet.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        tone: "success" | "good" | "danger" | "quiet";
        large?: boolean;
    }>(),
    {
        large: false,
    },
);
</script>

<template>
    <span
        aria-hidden="true"
        class="flex items-center justify-center rounded-full text-lg font-semibold"
        :class="[
            large ? 'size-12' : 'size-10',
            {
                success: 'bg-brand-dim text-brand-text',
                good: 'bg-tone-good/12 text-tone-good',
                danger: 'bg-danger/10 text-danger',
                quiet: 'bg-chip text-text-3',
            }[tone],
        ]"
    >
        <slot />
    </span>
</template>
