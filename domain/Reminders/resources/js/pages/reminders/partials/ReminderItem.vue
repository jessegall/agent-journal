<script setup lang="ts">
import ListPageItem from "@components/list/ListPageItem.vue";
import { dateTime } from "@shared/format";
import type { ReminderListItemData } from "@generated/types/reminders";

/**
 * One reminder in the list: its title, and when it is due in the viewer's own time with its state.
 */
defineProps<{ item: ReminderListItemData; selected: boolean }>();
</script>

<template>
    <ListPageItem :item="item" :selected="selected">
        <template #subline>
            <time :datetime="item.dueAt">{{ dateTime(item.dueAt) }}</time> ·
            <span data-reminder-status>{{ item.state }}</span>
        </template>
    </ListPageItem>
</template>
