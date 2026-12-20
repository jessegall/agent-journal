<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";

/**
 * The cross that closes what it stands in, such as a dialog, a panel or a tab.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        label: string;
        href?: string;
        size?: "lg" | "xs";
    }>(),
    {
        href: undefined,
        size: "lg",
    },
);
</script>

<template>
    <IconButton
        icon="close"
        v-bind="props"
        :round="size === 'lg'"
        :icon-size="size === 'lg' ? 14 : 12"
        :tooltip="false"
    />
</template>
