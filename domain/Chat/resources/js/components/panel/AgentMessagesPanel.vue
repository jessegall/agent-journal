<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import RecordReader from "@components/reader/RecordReader.vue";
import { clockTime } from "@shared/format";
import type { AgentMessagesData, ChatEntryData } from "@generated/types/chat";
import ChatAvatar from "../display/ChatAvatar.vue";
import ChatMessageBody from "../list/ChatMessageBody.vue";
import { useOpenedMessage } from "../../composables/useOpenedMessage";
import { timeLineOf } from "../conversation/chatTimes";
import ChatDivider from "../conversation/ChatDivider.vue";

/**
 * The panel beside a chat that shows what its agent and other agents write to each other, each message in full under the
 * name of its writer, opened at the message whose card was pressed. It is only read here.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agentMessages?: AgentMessagesData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");

// ----------[ Computed ]----------

const messages = computed(() => {
    const now = new Date();
    const items = (props.agentMessages?.entries.items ?? []).filter((entry) => entry.type === "message");

    return items.map((entry: ChatEntryData, index) => ({
        entry,
        timeLine: timeLineOf(entry.at, items[index - 1]?.at, now),
    }));
});

// ----------[ Composables ]----------

const { litId } = useOpenedMessage(list, () => messages.value.map(({ entry }) => entry.id));
</script>

<template>
    <template v-if="agentMessages">
        <RecordReader :reader="agentMessages.reader">
            <template #main>
                <div ref="list" class="flex flex-col gap-5 px-6 pt-5 pb-7" data-agent-messages>
                    <template v-for="{ entry, timeLine } in messages" :key="entry.id">
                        <template v-if="timeLine"><ChatDivider :text="timeLine" /></template>
                        <article
                            class="relative flex min-w-0 flex-col gap-1"
                            :class="{ 'chat-message-lit': entry.id === litId }"
                            :data-message-id="entry.id"
                            data-agent-message
                        >
                            <span class="flex items-center gap-[5px] text-badge text-text-3">
                                <ChatAvatar :author="entry.author" />
                                <span class="truncate font-medium text-text-2">{{ entry.author.name }}</span>
                                <span class="ml-auto flex-none pl-2 text-meta tabular-nums">
                                    {{ clockTime(entry.at) }}
                                </span>
                            </span>
                            <ChatMessageBody
                                :text="entry.text"
                                :html="entry.html"
                                :blocks="entry.textBlocks"
                                :attachments="entry.attachments"
                            />
                        </article>
                    </template>
                </div>
            </template>
        </RecordReader>
    </template>
</template>
