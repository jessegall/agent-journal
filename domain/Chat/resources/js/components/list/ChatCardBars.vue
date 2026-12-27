<script setup lang="ts">
import { computed, ref } from "vue";
import type { ChatCardEntryData } from "@generated/types/chat";
import DoneCardsToggle from "../display/DoneCardsToggle.vue";
import { cardOf, type CardPlaces } from "../../composables/useCardPlaces";
import ChatCardBar from "./ChatCardBar.vue";

/**
 * The cards that stand in the chat beside each other, each at a place of its own. Those that are done share one line,
 * which opens to show them where they stand.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: ChatCardEntryData[];
    places: CardPlaces;
}>();

const emit = defineEmits<{
    toggle: [entryId: string];
}>();

// ----------[ State ]----------

const showsJoined = ref(false);

// ----------[ Computed ]----------

const joined = computed(() => props.entries.filter(({ id }) => props.places.joinedIds.has(id)));

const shown = computed(() =>
    showsJoined.value ? props.entries : props.entries.filter((entry) => !joined.value.includes(entry)),
);
</script>

<template>
    <div class="grid grid-cols-[minmax(0,1fr)] gap-1.5" :data-card-places="entries[0].id">
        <template v-if="joined.length > 0">
            <DoneCardsToggle v-model:open="showsJoined" class="h-7 justify-self-start" :count="joined.length" />
        </template>
        <template v-for="entry in shown" :key="entry.id">
            <ChatCardBar
                :entry-id="entry.id"
                :quote="entry.quote"
                :card="cardOf(entry, places.cards)"
                :is-empty="places.emptyIds.has(entry.id)"
                :open="places.openIds.has(entry.id)"
                @update:open="emit('toggle', entry.id)"
            />
        </template>
    </div>
</template>
