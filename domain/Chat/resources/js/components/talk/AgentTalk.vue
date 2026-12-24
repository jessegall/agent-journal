<script setup lang="ts">
import { computed } from "vue";
import type { ChatMessageEntryData, SubagentMessageEntryData } from "@generated/types/chat";
import { timeLineOf } from "../conversation/chatTimes";
import ChatDivider from "../conversation/ChatDivider.vue";
import ChatAvatar from "../display/ChatAvatar.vue";
import SubagentMark from "../subagent/SubagentMark.vue";
import AgentTalkBubble from "./AgentTalkBubble.vue";

/**
 * What agents write to each other, as a talk with two sides: the agent of the chat on the right, the others on the left,
 * each message in a bubble and the name once above those that follow each other.
 */

// ----------[ Types ]----------

type TalkEntry = ChatMessageEntryData | SubagentMessageEntryData;
type Run = { key: string; timeLine: string | null; isOwn: boolean; entries: TalkEntry[] };

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        entries: TalkEntry[];
        ownActorIds?: string[];
        litId: string | null;
    }>(),
    {
        ownActorIds: () => [],
    },
);

// ----------[ Computed ]----------

const runs = computed(() => {
    const now = new Date();
    const found: Run[] = [];

    props.entries.forEach((entry, index) => {
        const previous = props.entries[index - 1];
        const timeLine = timeLineOf(entry.at, previous?.at, now) ?? null;

        if (timeLine === null && previous?.actorId === entry.actorId) {
            found.at(-1)!.entries.push(entry);
        } else {
            found.push({ key: entry.id, timeLine, isOwn: isOwn(entry), entries: [entry] });
        }
    });

    return found;
});

// ----------[ Methods ]----------

function isOwn(entry: TalkEntry): boolean {
    return entry.type === "subagent-message" ? !entry.message.isBySubagent : props.ownActorIds.includes(entry.actorId);
}

function isBySubagent(entry: TalkEntry): boolean {
    return entry.type === "subagent-message" && entry.message.isBySubagent;
}
</script>

<template>
    <div class="@container flex flex-col gap-5 px-4 pt-5 pb-7 sm:px-6" data-agent-talk>
        <template v-for="run in runs" :key="run.key">
            <template v-if="run.timeLine"><ChatDivider :text="run.timeLine" /></template>
            <section
                class="flex max-w-[calc(100%-28px)] min-w-0 flex-col gap-1 @lg:max-w-[calc(100%-72px)]"
                :class="run.isOwn ? 'items-end self-end' : 'items-start self-start'"
                :data-side="run.isOwn ? 'own' : 'other'"
            >
                <header
                    class="flex h-4.5 max-w-full items-center gap-1.5 text-small"
                    :class="{ 'flex-row-reverse': run.isOwn }"
                >
                    <template v-if="isBySubagent(run.entries[0])"><SubagentMark /></template>
                    <template v-else><ChatAvatar :author="run.entries[0].author" /></template>
                    <span class="truncate font-medium text-text-2">{{ run.entries[0].author.name }}</span>
                </header>
                <template v-for="entry in run.entries" :key="entry.id">
                    <AgentTalkBubble :entry="entry" :is-own="run.isOwn" :is-lit="entry.id === litId" />
                </template>
            </section>
        </template>
    </div>
</template>
