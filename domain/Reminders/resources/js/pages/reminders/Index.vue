<script setup lang="ts">
import ListRow from '@library/ListRow';
import ListPageLayout from '@/layouts/ListPageLayout.vue';
import { dateTime } from '@/library/format';
import type { RemindersPage } from '@generated/types/reminders';

/**
 * The calling actor's reminders, open ones first by due time, a page at a time.
 */
defineProps<{ reminders: NonNullable<RemindersPage['reminders']> }>();

function statusWord(status: string): string {
    return status.charAt(0).toUpperCase() + status.slice(1);
}
</script>

<template>
    <ListPageLayout
        title="Reminders"
        :is-empty="reminders.cards.length === 0"
        :empty="{
            title: 'No reminders yet',
            text: 'A reminder brings something back to you or an agent at the time you choose.',
            icon: 'bell',
        }"
        :page="reminders.page"
        :last-page="reminders.lastPage"
    >
        <ul role="list" data-reminders>
            <template v-for="card in reminders.cards" :key="card.id">
                <li>
                    <ListRow static>
                        <template #title>{{ card.title }}</template>
                        <template #trail>
                            <time :datetime="card.dueAt" class="text-text-3">{{ dateTime(card.dueAt) }}</time>
                            <span class="text-text-2" data-reminder-status>{{ statusWord(card.status) }}</span>
                        </template>
                    </ListRow>
                </li>
            </template>
        </ul>
    </ListPageLayout>
</template>
