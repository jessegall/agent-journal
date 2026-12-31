<script setup lang="ts">
import Icon, { type ShownIconName } from "@components/icon/Icon.vue";

/**
 * An icon in a grey square, such as the kind of a record before its title; the slot draws another mark in its place.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        icon?: ShownIconName;
        isLarge?: boolean;
    }>(),
    {
        icon: undefined,
    },
);
</script>

<template>
    <span
        class="picture-tile flex flex-none items-center justify-center rounded-button bg-chip text-text-2"
        :class="isLarge ? 'size-12' : 'size-9'"
        data-icon-tile
    >
        <slot>
            <template v-if="icon"><Icon :name="icon" :size="isLarge ? 24 : 18" /></template>
        </slot>
    </span>
</template>
