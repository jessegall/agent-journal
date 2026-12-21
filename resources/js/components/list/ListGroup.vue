<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import GroupLabel from "@components/list/GroupLabel.vue";

/**
 * The head of a group in a list: a band from edge to edge with the group's name and how many items it holds, which stays
 * in view while its items scroll. The head of a group that folds is a button, and stays in view at the foot as well.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    count: number;
    isFolding?: boolean;
}>();

const isOpen = defineModel<boolean>("open", { default: true });
</script>

<template>
    <component
        :is="isFolding ? 'button' : 'div'"
        :type="isFolding ? 'button' : undefined"
        :aria-expanded="isFolding ? isOpen : undefined"
        class="sticky top-0 z-2 flex h-8 w-full flex-none items-center gap-1.5 border-b border-line bg-bg-2 px-4 text-left"
        :class="{
            'bottom-0 shadow-[0_-1px_0_var(--line)] outline-none before:absolute before:inset-x-2 before:inset-y-[3px] before:rounded-control hover:before:bg-hover focus-visible:before:outline-2 focus-visible:before:-outline-offset-2 focus-visible:before:outline-focus':
                isFolding,
        }"
        data-list-group
        @click="isOpen = !isOpen"
    >
        <GroupLabel class="relative font-medium text-text-2">{{ label }}</GroupLabel>
        <span class="relative text-small text-text-3 tabular-nums" data-list-group-count>{{ count }}</span>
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
