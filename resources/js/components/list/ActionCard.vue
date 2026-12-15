<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";

/**
 * A card that is one way on: its icon (or the mark the slot draws) in a grey square, a title, the line under it and a
 * chevron, all one button. A stacked card stands its icon above the words and has no chevron, for a start page.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        icon?: IconName;
        title: string;
        line?: string;
        stacked?: boolean;
    }>(),
    {
        icon: undefined,
        line: undefined,
        stacked: false,
    },
);
</script>

<template>
    <BaseButton
        class="flex w-full gap-3.5 rounded-card border border-border-2 bg-bg p-4 text-left text-text transition-colors hover:border-border-3 hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
        :class="stacked ? 'flex-col items-start' : 'items-start'"
        data-action-card
    >
        <IconTile :icon="icon">
            <template v-if="$slots.mark" #default>
                <span class="flex"><slot name="mark" /></span>
            </template>
        </IconTile>
        <span class="flex min-w-0 flex-1 flex-col gap-1">
            <span class="text-(length:--text-card) font-medium">{{ title }}</span>
            <template v-if="line">
                <span class="text-small leading-normal text-text-3">{{ line }}</span>
            </template>
        </span>
        <template v-if="!stacked">
            <span class="mt-[11px] text-text-3"><Icon name="chevron" :size="14" /></span>
        </template>
    </BaseButton>
</template>
