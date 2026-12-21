<script setup lang="ts">
import { computed } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import LoadedList from "@components/list/LoadedList.vue";
import PanelList from "@components/list/PanelList.vue";
import type { ChatPanelData } from "@generated/types/chat";
import type { ChatTasksPage } from "@generated/types/tasks";
import CurrentTaskCard from "./CurrentTaskCard.vue";

/**
 * The panel beside a chat with its tasks: the one its agent works on now as a card on top, and the others in the groups
 * of their status. A task on the card is not repeated below it.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Partial<Pick<ChatTasksPage, "items" | "currentTask">> & {
        panel: Pick<ChatPanelData, "emptyNotice" | "endedNotice">;
    }
>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const shownAbove = computed(() => {
    const { currentTask } = props;

    return currentTask ? [currentTask.key, ...currentTask.others.map(({ key }) => key)] : [];
});

const items = computed(() => props.items?.filter(({ key }) => !shownAbove.value.includes(key)));
const isAlone = computed(() => Boolean(props.currentTask) && items.value?.length === 0);

/** The notice above the list once every task has ended. */
const endedNotice = computed(() => {
    const hasAllEnded = items.value?.every(({ group }) => group?.isFolded === true);

    return hasAllEnded && !props.currentTask ? props.panel.endedNotice : null;
});
</script>

<template>
    <template v-if="currentTask">
        <CurrentTaskCard :task="currentTask" />
    </template>
    <template v-if="!isAlone">
        <LoadedList v-slot="{ items: loaded }" :items="items" :empty="panel.emptyNotice">
            <template v-if="endedNotice">
                <EmptyState
                    density="panel"
                    :icon="endedNotice.icon"
                    :title="endedNotice.title"
                    :text="endedNotice.text"
                />
            </template>
            <PanelList :items="loaded" />
        </LoadedList>
    </template>
</template>
