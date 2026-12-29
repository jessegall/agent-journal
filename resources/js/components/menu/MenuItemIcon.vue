<script setup lang="ts">
import Icon, { type ShownIconName } from "@components/icon/Icon.vue";

/**
 * The leading icon of a menu item, or an empty space of the same size, so the labels of a menu line up.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: ShownIconName | null;
}>();
</script>

<template>
    <span class="flex size-3.5 items-center">
        <template v-if="icon"><Icon :name="icon" :size="14" /></template>
    </span>
</template>
