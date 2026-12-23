<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";

/**
 * The dots of an item's menu at its right end, in the middle or on its first line, shown under the pointer, with the
 * focus in the item, while the menu is open and where there is no pointer.
 */

// ----------[ Setup ]----------

defineProps<{
    mark: string;
    subject: string;
    position?: "middle" | "firstLine" | "largeFirstLine";
}>();

const POSITIONS = { middle: "top-1/2 -translate-y-1/2", firstLine: "top-1", largeFirstLine: "top-2" };
</script>

<template>
    <span
        class="absolute opacity-0 group-focus-within/item:opacity-100 group-hover/item:opacity-100 has-aria-expanded:opacity-100 pointer-coarse:opacity-100"
        :class="POSITIONS[position ?? 'middle']"
    >
        <ItemMenuButton :mark="mark" :subject="subject" />
    </span>
</template>
