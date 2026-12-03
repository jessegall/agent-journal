<script setup lang="ts">
import ListPageLayout from "@library/ListPageLayout";
import ListPageRow from "@library/ListPageRow";
import type { ListPageItem } from "@library/listPageConfig";
import { dateTime } from "@library/format";
import type { RemindersPage } from "@generated/types/reminders";

/**
 * The calling actor's reminders, open ones first by due time, a page at a time.
 */
defineProps<{ reminders: NonNullable<RemindersPage["reminders"]> }>();

type ReminderCard = NonNullable<RemindersPage["reminders"]>["cards"][number];

function rowOf(card: ReminderCard): ListPageItem {
    return { key: card.id, label: card.title, icon: "bell" };
}

function statusWord(status: string): string {
    return status.charAt(0).toUpperCase() + status.slice(1);
}
</script>

<template>
    <ListPageLayout
        title="Reminders"
        :items="reminders.cards"
        :row-of="rowOf"
        :pager="{ page: reminders.page, lastPage: reminders.lastPage }"
        :empty="{
            icon: 'bell',
            title: 'No reminders yet',
            text: 'A reminder brings something back to you or an agent at the time you choose.',
        }"
        data-reminders
    >
        <template #item="{ item, row, selected }">
            <ListPageRow :item="row" :selected="selected">
                <template #subline>
                    <time :datetime="item.dueAt">{{ dateTime(item.dueAt) }}</time> ·
                    <span data-reminder-status>{{ statusWord(item.status) }}</span>
                </template>
            </ListPageRow>
        </template>
    </ListPageLayout>
</template>
