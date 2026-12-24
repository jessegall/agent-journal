<script setup lang="ts">
import { computed } from "vue";
import type { TalkMessageData } from "@generated/types/chat";
import { timeLineOf } from "../conversation/chatTimes";
import ChatDivider from "../conversation/ChatDivider.vue";
import AgentTalkBubble from "./AgentTalkBubble.vue";
import TalkMember from "./TalkMember.vue";

/**
 * What agents write to each other, as a talk with two sides: the agent of the chat on the right, the others on the left,
 * each message in a bubble and the name once above those that follow each other.
 */

// ----------[ Types ]----------

type Run = { first: TalkMessageData; timeLine: string | null; messages: TalkMessageData[] };

// ----------[ Setup ]----------

const props = defineProps<{
    messages: TalkMessageData[];
    litId: string | null;
}>();

// ----------[ Computed ]----------

const runs = computed(() => {
    const now = new Date();
    const found: Run[] = [];

    for (const message of props.messages) {
        const run = found.at(-1);
        const timeLine = timeLineOf(message.at, run?.messages.at(-1)?.at, now) ?? null;

        if (timeLine === null && run?.first.actorId === message.actorId) {
            run.messages.push(message);
        } else {
            found.push({ first: message, timeLine, messages: [message] });
        }
    }

    return found;
});
</script>

<template>
    <div class="@container flex flex-col gap-5 px-4 pt-5 pb-7 sm:px-6" data-agent-talk>
        <template v-for="run in runs" :key="run.first.id">
            <template v-if="run.timeLine"><ChatDivider :text="run.timeLine" /></template>
            <section
                class="flex max-w-[calc(100%-28px)] min-w-0 flex-col gap-1 @lg:max-w-[calc(100%-72px)]"
                :class="run.first.isOwn ? 'items-end self-end' : 'items-start self-start'"
                :data-side="run.first.isOwn ? 'own' : 'other'"
            >
                <header class="flex h-4.5 max-w-full text-small">
                    <TalkMember
                        :class="{ 'flex-row-reverse': run.first.isOwn }"
                        :name="run.first.author.name"
                        :author="run.first.author"
                        :is-subagent="run.first.isBySubagent"
                    />
                </header>
                <template v-for="message in run.messages" :key="message.id">
                    <AgentTalkBubble :message="message" :is-lit="message.id === litId" />
                </template>
            </section>
        </template>
    </div>
</template>
