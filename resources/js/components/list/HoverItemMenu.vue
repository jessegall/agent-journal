<script setup lang="ts">
import ItemMenuButton from "@components/list/ItemMenuButton.vue";

/**
 * The dots of an item's menu at its right end, shown under the pointer, with the focus in the item, while the menu is
 * open and where there is no pointer.
 */

// ----------[ Setup ]----------

defineProps<{
    mark: string;
    subject: string;
}>();
</script>

<template>
    <span
        class="absolute top-1/2 -translate-y-1/2 opacity-0 group-focus-within/item:opacity-100 group-hover/item:opacity-100 has-aria-expanded:opacity-100 pointer-coarse:opacity-100"
    >
        <ItemMenuButton :mark="mark" :subject="subject" />
    </span>
</template>
