<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import type { AutomationListItemData } from "@generated/types/automation";
import { clockTime } from "@shared/format";

/** An automation's trigger, action, and state beside its chat's other automations. */

// ----------[ Setup ]----------

defineProps<{
    item: AutomationListItemData;
    selected: boolean;
}>();
</script>

<template>
    <ListPageItem :item="item" :selected="selected">
        <template v-if="item.iconStatusLabel" #trail>
            <span
                class="text-meta whitespace-nowrap text-text-3"
                :class="{ 'text-tone-warn': item.iconStatus === 'waiting' }"
            >
                {{ item.iconStatusLabel }}
                <template v-if="item.checkedAt">
                    · <time :datetime="item.checkedAt">{{ clockTime(item.checkedAt) }}</time>
                </template>
            </span>
        </template>
    </ListPageItem>
</template>
