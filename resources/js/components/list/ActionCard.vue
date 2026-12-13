<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * A card that is one way on: its icon (or the mark the slot draws) in a grey square, a title, the line under it and a chevron, all one button.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        icon?: IconName;
        title: string;
        line: string;
    }>(),
    {
        icon: undefined,
    },
);
</script>

<template>
    <BaseButton
        class="flex w-full items-start gap-3.5 rounded-card border border-border-2 bg-bg p-4 text-left text-text transition-colors hover:border-border-3 hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
        data-action-card
    >
        <span class="flex size-9 flex-none items-center justify-center rounded-button bg-chip text-text-2">
            <slot name="mark">
                <template v-if="icon"><Icon :name="icon" :size="18" /></template>
            </slot>
        </span>
        <span class="flex min-w-0 flex-1 flex-col gap-1">
            <span class="text-(length:--text-card) font-medium">{{ title }}</span>
            <span class="text-small leading-normal text-text-3">{{ line }}</span>
        </span>
        <span class="mt-[11px] text-text-3"><Icon name="chevron" :size="14" /></span>
    </BaseButton>
</template>
