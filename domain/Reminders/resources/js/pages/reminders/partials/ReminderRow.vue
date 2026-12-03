<script setup lang="ts">
import ListPageRow from "@components/list/ListPageRow.vue";
import { dateTime } from "@shared/format";
import type { ReminderRowData } from "@generated/types/reminders";

/**
 * One reminder in the list: its title, and when it is due in the viewer's own time with its state.
 */
defineProps<{ item: ReminderRowData; selected: boolean }>();
</script>

<template>
    <ListPageRow :item="item" :selected="selected">
        <template #subline>
            <time :datetime="item.dueAt">{{ dateTime(item.dueAt) }}</time> ·
            <span data-reminder-status>{{ item.state }}</span>
        </template>
    </ListPageRow>
</template>
