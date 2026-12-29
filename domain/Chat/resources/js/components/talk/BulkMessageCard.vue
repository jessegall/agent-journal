<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { BulkMessageEntryData } from "@generated/types/chat";
import AnswerRequested from "../display/AnswerRequested.vue";
import BulkReceivers from "./BulkReceivers.vue";
import TalkCard from "../display/TalkCard.vue";
import TalkHead from "./TalkHead.vue";
import TalkText from "./TalkText.vue";

/**
 * One message an agent wrote to several agents, as one card: its words once, and how many of them have it. That line
 * opens the agents under each other, each with how far the message came.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: BulkMessageEntryData;
}>();

const MARKS_SHOWN = 3;
const LINES_SHOWN = 6;

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const writer = computed(() => ({ name: props.entry.author.name, author: props.entry.author }));
const authors = computed(() => props.entry.receivers.map(({ author }) => author));
const count = computed(() => authors.value.length);
const delivered = computed(() => props.entry.receivers.filter(({ delivery }) => delivery.state !== "waiting").length);

const readers = computed(() => ({
    name:
        count.value === 1
            ? authors.value[0].name
            : translate("chat.frontend.list.bulk_message.agents", { count: count.value }),
    authors: authors.value.slice(0, MARKS_SHOWN),
}));
</script>

<template>
    <TalkCard
        :quote="entry.quote"
        :subject="readers.name"
        :aria-label="translate('chat.frontend.list.started_agent.message_to', { name: readers.name })"
        data-bulk-message
    >
        <template #head><TalkHead :from="writer" :to="readers" :at="entry.at" /></template>
        <template v-if="entry.text"><TalkText :entry="entry" :shown-lines="LINES_SHOWN" /></template>
        <template #state>
            <BaseButton
                class="-ml-1 flex h-6 items-center gap-1 rounded-control px-1 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
                :aria-expanded="isOpen"
                data-bulk-delivered
                @click="isOpen = !isOpen"
            >
                <Icon name="chevron" :size="12" :class="{ 'rotate-90': isOpen }" />
                {{ translate("chat.frontend.list.bulk_message.delivered", { delivered, count }) }}
            </BaseButton>
            <template v-if="entry.requestsAnswer"><AnswerRequested /></template>
        </template>
        <template #lines>
            <template v-if="isOpen"><BulkReceivers class="-mx-3 mt-1.5 -mb-2" :receivers="entry.receivers" /></template>
        </template>
    </TalkCard>
</template>
