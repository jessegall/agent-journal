<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { Icon as IconName } from "@/generated/types/core";

/**
 * The leading icon of a menu item, or an empty space of the same size, so the labels of a menu line up.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName | null;
}>();
</script>

<template>
    <span class="flex size-3.5 items-center">
        <template v-if="icon"><Icon :name="icon" :size="14" /></template>
    </span>
</template>
