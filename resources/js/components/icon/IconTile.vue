<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * An icon in a grey square, such as the kind of a record before its title; the slot draws another mark in its place.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        icon?: IconName;
    }>(),
    {
        icon: undefined,
    },
);
</script>

<template>
    <span
        class="picture-tile flex size-9 flex-none items-center justify-center rounded-button bg-chip text-text-2"
        data-icon-tile
    >
        <slot>
            <template v-if="icon"><Icon :name="icon" :size="18" /></template>
        </slot>
    </span>
</template>
