<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The buttons at the end of an item of a list.
 */

// ----------[ Setup ]----------

defineProps<{
    actions: ListPageItemData["actions"];
}>();
</script>

<template>
    <template v-for="action in actions" :key="action.label">
        <PageActionButton :action="action" data-list-item-action />
    </template>
</template>
