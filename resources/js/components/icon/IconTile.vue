<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * An icon in a grey square, such as the kind of a record before its title; the slot draws another mark in its place.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        icon?: IconName;
        size?: "md" | "lg";
    }>(),
    {
        icon: undefined,
        size: "md",
    },
);
</script>

<template>
    <span
        class="flex flex-none items-center justify-center bg-chip text-text-2"
        :class="size === 'lg' ? 'size-10 rounded-menu' : 'size-9 rounded-button'"
        data-icon-tile
    >
        <slot>
            <template v-if="icon"><Icon :name="icon" :size="18" /></template>
        </slot>
    </span>
</template>
