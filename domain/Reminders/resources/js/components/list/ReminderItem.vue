<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import { dateTime } from "@shared/format";
import type { ReminderListItemData } from "@generated/types/reminders";

/**
 * One reminder in the list: its title, and when it is due in the viewer's own time with its state. Whether it is
 * selected falls through to the row.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ReminderListItemData;
}>();
</script>

<template>
    <ListPageItem :item="item">
        <template #subline>
            <time :datetime="item.dueAt">{{ dateTime(item.dueAt) }}</time>
            ·
            <span data-reminder-state>{{ item.state }}</span>
        </template>
    </ListPageItem>
</template>
