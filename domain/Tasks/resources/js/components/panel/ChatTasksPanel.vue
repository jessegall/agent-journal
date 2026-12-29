<script setup lang="ts">
import { computed } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import LoadedList from "@components/list/LoadedList.vue";
import PanelList from "@components/list/PanelList.vue";
import { shownItemsOf } from "@shared/usePanelListPages";
import type { ChatPanelData } from "@generated/types/chat";
import type { ChatTasksPage } from "@generated/types/tasks";

/**
 * The panel beside a chat with its tasks in the groups of their status, those in focus of an agent first.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Pick<ChatTasksPage, "items"> & {
        panel: Pick<ChatPanelData, "emptyNotice" | "endedNotice">;
    }
>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const shownItems = computed(() => shownItemsOf(props.items));

const endedNotice = computed(() => {
    const hasAllEnded = shownItems.value.every(({ group }) => group?.isFolded === true);

    return hasAllEnded ? props.panel.endedNotice : null;
});
</script>

<template>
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