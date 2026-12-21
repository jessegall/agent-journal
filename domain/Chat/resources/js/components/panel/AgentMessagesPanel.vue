<script setup lang="ts">
import { computed } from "vue";
import RecordReader from "@components/reader/RecordReader.vue";
import RichText from "@components/text/RichText.vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import { clockTime } from "@shared/format";
import type { AgentMessagesData, ChatEntryData } from "@generated/types/chat";
import ChatAvatar from "../display/ChatAvatar.vue";
import MessageFiles from "../list/MessageFiles.vue";
import { timeLineOf } from "../conversation/chatTimes";
import ChatDivider from "../conversation/ChatDivider.vue";

/**
 * The panel beside a chat that shows what its agent and other agents write to each other, each message in full under the
 * name of its writer. It is only read here.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agentMessages?: AgentMessagesData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const messages = computed(() => {
    const now = new Date();
    const items = (props.agentMessages?.entries.items ?? []).filter((entry) => entry.type === "message");

    return items.map((entry: ChatEntryData, index) => ({
        entry,
        timeLine: timeLineOf(entry.at, items[index - 1]?.at, now),
    }));
});
</script>

<template>
    <template v-if="agentMessages">
        <RecordReader :reader="agentMessages.reader">
            <template #main>
                <div class="flex flex-col gap-5 px-6 pt-5 pb-7" data-agent-messages>
                    <template v-for="{ entry, timeLine } in messages" :key="entry.id">
                        <template v-if="timeLine"><ChatDivider :text="timeLine" /></template>
                        <article class="flex min-w-0 flex-col gap-1" data-agent-message>
                            <span class="flex items-center gap-[5px] text-badge text-text-3">
                                <ChatAvatar :author="entry.author" />
                                <span class="truncate font-medium text-text-2">{{ entry.author.name }}</span>
                                <span class="ml-auto flex-none pl-2 text-meta tabular-nums">
                                    {{ clockTime(entry.at) }}
                                </span>
                            </span>
                            <template v-if="entry.attachments.length > 0"><MessageFiles :message="entry" /></template>
                            <template v-if="entry.textBlocks.length > 0">
                                <TextBlocks :blocks="entry.textBlocks" />
                            </template>
                            <template v-else><RichText class="text-body" :html="entry.html" /></template>
                        </article>
                    </template>
                    <p class="text-small text-text-3">{{ agentMessages.readOnlyLine }}</p>
                </div>
            </template>
        </RecordReader>
    </template>
</template>
