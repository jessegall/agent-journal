<script setup lang="ts">
import { computed } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import LoadedList from "@components/list/LoadedList.vue";
import PanelList from "@components/list/PanelList.vue";
import { shownItemsOf } from "@shared/usePanelListPages";
import type { ChatPanelData } from "@generated/types/chat";
import type { ChatTasksPage } from "@generated/types/tasks";
import CurrentTaskCard from "./CurrentTaskCard.vue";

/**
 * The panel beside a chat with its tasks: the one its agent works on now as a card on top, and all of them in the groups
 * of their status. The one on the card stands in its group too, so a group always holds all its tasks.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Pick<ChatTasksPage, "items" | "currentTask"> & {
        panel: Pick<ChatPanelData, "emptyNotice" | "endedNotice">;
    }
>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const shownItems = computed(() => shownItemsOf(props.items));

const isAlone = computed(() => Boolean(props.currentTask) && shownItems.value.length === 0);

const endedNotice = computed(() => {
    const hasAllEnded = shownItems.value.every(({ group }) => group?.isFolded === true);

    return hasAllEnded && !props.currentTask ? props.panel.endedNotice : null;
});
</script>

<template>
    <template v-if="currentTask">
        <CurrentTaskCard :task="currentTask" />
    </template>
    <template v-if="!isAlone">
        <LoadedList v-slot="{ items: loaded }" :items="shownItems" :empty="panel.emptyNotice">
            <template v-if="endedNotice">
                <EmptyState
                    density="panel"
                    :icon="endedNotice.icon"
                    :title="endedNotice.title"
                    :text="endedNotice.text"
                />
            </template>
            <PanelList :items="loaded" :older-counts="items.olderCounts" />
        </LoadedList>
    </template>
</template>
