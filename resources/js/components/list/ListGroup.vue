<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import { translate } from "@shared/translate";
import type { PanelListSize } from "@shared/usePanelListView";

/**
 * The head of a group in a list: a band from edge to edge with the group's name and how many items it holds, which stays
 * in view while its items scroll. The head of a group that folds is a button; in a panel it stays in view at the bottom as
 * well. On a page a section has the same band, higher, and a quiet group a heading without one, with a thin line above it
 * between two groups. A folded head says how many of its items wait for somebody.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        count: number;
        isFolding?: boolean;
        variant?: "panel" | "page" | "section";
        hasLine?: boolean;
        waitingCount?: number;
        size?: PanelListSize;
    }>(),
    {
        variant: "panel",
        size: "normal",
        waitingCount: 0,
    },
);

const isOpen = defineModel<boolean>("open", { default: true });

const HEIGHTS = { compact: "h-7", normal: "h-8", large: "h-9" };

// ----------[ Computed ]----------

// A button names itself, so a heading around it is up to the list.
const isHeading = computed(() => props.variant !== "panel" && !props.isFolding);
</script>

<template>
    <component
        :is="isFolding ? 'button' : 'div'"
        :type="isFolding ? 'button' : undefined"
        :aria-expanded="isFolding ? isOpen : undefined"
        class="sticky top-0 z-2 flex w-full flex-none items-center gap-1.5 px-4 text-left"
        :class="{
            'border-b border-line bg-bg-2': variant !== 'page',
            [HEIGHTS[size]]: variant === 'panel',
            'h-9.25 shadow-[0_-1px_0_var(--line)] pointer-coarse:h-12.5': variant === 'section',
            'h-8.5 bg-bg pt-1': variant === 'page',
            'after:absolute after:inset-x-4 after:-top-px after:h-px after:bg-line': hasLine,
            'outline-none before:absolute before:inset-x-2 before:inset-y-[3px] before:rounded-control hover:before:bg-hover focus-visible:before:outline-2 focus-visible:before:-outline-offset-2 focus-visible:before:outline-focus':
                isFolding,
            'bottom-0 shadow-[0_-1px_0_var(--line)]': isFolding && variant === 'panel',
        }"
        data-list-group
        @click="isOpen = !isOpen"
    >
        <GroupLabel
            class="relative"
            :class="{
                'font-medium text-text-2': variant === 'panel',
                'font-medium text-text!': variant === 'section',
                'text-body!': size === 'large' || variant === 'section',
            }"
            :role="isHeading ? 'heading' : undefined"
            :aria-level="isHeading ? 2 : undefined"
        >
            {{ label }}
        </GroupLabel>
        <span
            class="relative tabular-nums"
            :class="[
                variant === 'page' ? 'text-text-4' : 'text-text-3',
                variant === 'section' ? 'text-body' : 'text-small',
            ]"
            data-list-group-count
        >
            {{ count }}
        </span>
        <template v-if="!isOpen && waitingCount > 0">
            <span
                class="relative ml-auto flex items-center gap-1 text-small text-tone-warn tabular-nums"
                :title="translate('core.frontend.layout.child_card_button.needs_you')"
                data-list-group-waiting
            >
                <span
                    class="grid size-3.5 place-items-center rounded-full bg-tone-warn text-[10px] leading-none font-bold text-bg"
                    aria-hidden="true"
                >
                    !
                </span>
                {{ waitingCount }}
            </span>
        </template>
        <template v-if="isFolding">
            <span
                class="relative ml-auto text-text-3 [[data-list-group-waiting]+&]:ml-1.5 transition-transform duration-(--duration-hover) motion-reduce:transition-none"
                :class="{ 'rotate-90': isOpen }"
            >
                <Icon name="chevron" :size="12" />
            </span>
        </template>
    </component>
</template>
