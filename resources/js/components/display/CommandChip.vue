<script setup lang="ts">
/**
 * One command as agents type it, in a small grey chip; a command left out is struck through, and one another toolkit
 * gives too shows red.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        name: string;
        isLeftOut?: boolean;
        isClashing?: boolean;
    }>(),
    {
        isLeftOut: false,
        isClashing: false,
    },
);
</script>

<template>
    <span
        class="inline-flex h-[17px] items-center rounded-[4px] bg-chip px-[5px] font-mono text-[10.5px] leading-none"
        :class="{
            'text-tone-warn line-through': isLeftOut,
            'text-danger': isClashing,
            'text-text-2': !isLeftOut && !isClashing,
        }"
        data-command-chip
    >
        {{ name }}
    </span>
</template>
