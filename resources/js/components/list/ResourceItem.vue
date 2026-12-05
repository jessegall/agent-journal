<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * A record as it shows inside a menu or a dropdown: the icon, name and line its list item is drawn with everywhere
 * else, in a smaller tile, so the same record always looks the same. One line leaves the line out, for a button.
 */
withDefaults(defineProps<{ item: ListPageItemData; isOneLine?: boolean }>(), { isOneLine: false });
</script>

<template>
    <span class="flex min-w-0 items-center gap-2.5" data-resource-item>
        <template v-if="item.icon">
            <span class="grid shrink-0 place-items-center rounded-field border border-line bg-chip text-text-2" :class="isOneLine ? 'size-5' : 'size-6'">
                <Icon :name="item.icon" :size="13" />
            </span>
        </template>
        <span class="flex min-w-0 flex-col">
            <span class="truncate text-text">{{ item.label }}</span>
            <template v-if="item.line && !isOneLine">
                <span class="truncate text-badge text-text-3">{{ item.line }}</span>
            </template>
        </span>
    </span>
</template>
