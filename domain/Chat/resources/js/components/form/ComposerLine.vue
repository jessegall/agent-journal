<script setup lang="ts">
/**
 * A line beside the box a message is written in, such as the message it replies to, marked by a bar on its left.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        tone?: "quiet" | "danger";
    }>(),
    {
        tone: "quiet",
    },
);
</script>

<template>
    <div
        class="flex min-w-0 items-center gap-1.5 border-l-2 pl-2 text-small text-text-3"
        :class="tone === 'danger' ? 'border-danger' : 'border-line'"
    >
        <slot />
    </div>
</template>
