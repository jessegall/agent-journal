<script setup lang="ts">
import Icon, { type IconName } from "@components/icon/Icon.vue";

/**
 * A short text after its icon, in the size and colour of the place it stands in.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        icon: IconName;
        text: string;
        size?: number;
    }>(),
    {
        size: 12,
    },
);
</script>

<template>
    <span class="inline-flex items-center gap-1.5">
        <Icon :name="icon" :size="size" />
        {{ text }}
    </span>
</template>
