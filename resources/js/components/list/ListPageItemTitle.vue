<script setup lang="ts">
import NamingName from "@components/text/NamingName.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The name of an item of a list page, with its tag beside it and, at the end of the line, its few words.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ListPageItemData;
    quietDetail?: boolean;
    mediumName?: boolean;
}>();
</script>

<template>
    <span class="flex min-w-0 items-baseline gap-2">
        <span class="min-w-0 truncate" :class="{ 'font-medium': mediumName }">
            <NamingName :is-naming="item.isNaming" :name="item.label" />
        </span>
        <template v-if="item.tag">
            <span class="flex-none text-small text-tone-work" data-list-item-tag>{{ item.tag }}</span>
        </template>
        <template v-if="item.detail">
            <span
                class="ml-auto flex-none pl-2 text-small"
                :class="quietDetail ? 'text-text-3' : 'text-text-2'"
                data-list-item-detail
            >
                {{ item.detail }}
            </span>
        </template>
    </span>
</template>
