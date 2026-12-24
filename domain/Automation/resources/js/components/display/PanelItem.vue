<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";

/**
 * One line of the panel of a chat that opens something: its name with what the default slot says of it below, an icon
 * before it and a word at its end.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();

defineSlots<{
    icon?: () => unknown;
    default?: () => unknown;
    end?: () => unknown;
}>();
</script>

<template>
    <BaseButton
        class="flex w-full items-center gap-3 px-4 py-2 text-left hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus disabled:opacity-60 pointer-coarse:min-h-14"
    >
        <slot name="icon" />
        <span class="grid min-w-0 flex-1 text-small text-text-3">
            <span class="truncate text-body font-medium text-text">{{ name }}</span>
            <slot />
        </span>
        <slot name="end" />
    </BaseButton>
</template>
