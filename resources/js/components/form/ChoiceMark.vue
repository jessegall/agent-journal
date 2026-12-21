<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * The mark at the end of a choice in a menu or a dropdown: a circle with a dot in the chosen one of a few, and a box with a
 * tick where several can be chosen.
 */

// ----------[ Setup ]----------

defineProps<{
    isChosen: boolean;
    takesSeveral?: boolean;
}>();
</script>

<template>
    <span
        class="grid size-3.5 flex-none place-items-center border-[1.2px] transition-colors duration-(--duration-hover) motion-reduce:transition-none pointer-coarse:size-4.5"
        :class="[
            takesSeveral ? 'rounded-[4px]' : 'rounded-full',
            isChosen ? 'border-brand' : 'border-text-4 group-hover/choice:border-text-2',
            { 'bg-brand text-on-brand': isChosen && takesSeveral },
        ]"
        aria-hidden="true"
        :data-choice-mark="isChosen ? 'chosen' : 'open'"
    >
        <template v-if="takesSeveral">
            <template v-if="isChosen"><Icon name="tick" :size="10" bold /></template>
        </template>
        <template v-else>
            <span
                class="size-1.75 rounded-full bg-brand transition-transform duration-120 motion-reduce:transition-none pointer-coarse:size-2.25"
                :class="isChosen ? 'scale-100' : 'scale-0'"
            />
        </template>
    </span>
</template>
