<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import ActivityWindow from '@/web/pages/web/partials/ActivityWindow.vue';
import { liveStage, retryLiveConnection } from '@library/liveConnection';
import { useWindowReload } from '@library/useWindowQuery';
import type { ActivityEventData, ActivityWindowData } from '@/types/generated';

/**
 * What the agents of this project did, newest at the bottom. Every read the server pushes is merged into the events
 * held by id, so nothing shown is dropped; reaching the top reads the page before the oldest event held, and a failed
 * read of it can be tried again; then the part asks for the newest page again.
 */
const props = defineProps<ActivityWindowData>();
// A new object per answer, so every pushed read is merged, also one alike the last.
const data = computed(() => ({ ...props }));

const reload = useWindowReload();
const held = ref(new Map<string, ActivityEventData>());
const hasOlder = ref(data.value.hasOlder);
const readingOlder = ref(false);

const events = computed(() =>
    [...held.value.values()].sort((first, second) =>
        first.occurredAt === second.occurredAt
            ? first.id.localeCompare(second.id)
            : Date.parse(first.occurredAt) - Date.parse(second.occurredAt),
    ),
);

function hold(read: ActivityEventData[]): void {
    const merged = new Map(held.value);

    for (const event of read) {
        merged.set(event.id, event);
    }

    held.value = merged;
}

hold(data.value.events);

const ignoreFailure = { onNetworkError: () => true, onHttpException: () => true };

/**
 * A failed read of the older page ends it, so the next scroll can read it again.
 */
function endOlderRead(): boolean {
    readingOlder.value = false;

    return true;
}

watch(data, (answer) => {
    hold(answer.events);

    if (!readingOlder.value) {
        return;
    }

    hasOlder.value = answer.hasOlder;
    readingOlder.value = false;
    // Back to the newest page, so the next pushed read is of the newest entries again.
    reload({ before: '' }, ignoreFailure);
});

function readOlder(): void {
    const oldest = events.value[0];

    if (oldest === undefined || readingOlder.value) {
        return;
    }

    readingOlder.value = true;
    reload({ before: oldest.id }, { onNetworkError: endOlderRead, onHttpException: endOlderRead });
}
</script>

<template>
    <ActivityWindow
        :events="events"
        :connection="liveStage === 'subscribed' ? 'connected' : 'disconnected'"
        :has-older="hasOlder"
        @older="readOlder"
        @reconnect="retryLiveConnection"
    />
</template>
