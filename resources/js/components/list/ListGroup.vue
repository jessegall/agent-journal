<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import type { PanelListSize } from "@shared/usePanelListView";

/**
 * The head of a group in a list: a band from edge to edge with the group's name and how many items it holds, which stays
 * in view while its items scroll. The head of a group that folds is a button, and stays in view at the bottom as well. On a
 * page it is a quiet heading without a band, with a thin line above it between two groups.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        label: string;
        count: number;
        isFolding?: boolean;
        variant?: "panel" | "page";
        hasLine?: boolean;
        size?: PanelListSize;
    }>(),
    {
        variant: "panel",
        size: "normal",
    },
);

const HEIGHTS = { compact: "h-7", normal: "h-8", large: "h-9" };

const isOpen = defineModel<boolean>("open", { default: true });
</script>

<template>
    <component
        :is="isFolding ? 'button' : 'div'"
        :type="isFolding ? 'button' : undefined"
        :aria-expanded="isFolding ? isOpen : undefined"
        class="sticky top-0 z-2 flex w-full flex-none items-center gap-1.5 px-4 text-left"
        :class="{
            [`${HEIGHTS[size]} border-b border-line bg-bg-2`]: variant === 'panel',
            'h-8.5 bg-bg pt-1': variant === 'page',
            'before:absolute before:inset-x-4 before:-top-px before:h-px before:bg-line': hasLine,
            'bottom-0 shadow-[0_-1px_0_var(--line)] outline-none before:absolute before:inset-x-2 before:inset-y-[3px] before:rounded-control hover:before:bg-hover focus-visible:before:outline-2 focus-visible:before:-outline-offset-2 focus-visible:before:outline-focus':
                isFolding,
        }"
        data-list-group
        @click="isOpen = !isOpen"
    >
        <GroupLabel
            class="relative"
            :class="{ 'font-medium text-text-2': variant === 'panel', 'text-body!': size === 'large' }"
            :role="variant === 'page' ? 'heading' : undefined"
            :aria-level="variant === 'page' ? 2 : undefined"
        >
            {{ label }}
        </GroupLabel>
        <span
            class="relative text-small tabular-nums"
            :class="variant === 'page' ? 'text-text-4' : 'text-text-3'"
            data-list-group-count
        >
            {{ count }}
        </span>
        <template v-if="isFolding">
            <span
                class="relative ml-auto text-text-3 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="{ 'rotate-90': isOpen }"
            >
                <Icon name="chevron" :size="12" />
            </span>
        </template>
    </component>
</template>
