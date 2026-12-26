<script setup lang="ts">
import { onBeforeUpdate, ref, useTemplateRef, watch } from "vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import ChatBubble from "./ChatBubble.vue";
import RollTransition from "./RollTransition.vue";
import type { ChatAgentTextData } from "@generated/types/chat";

/**
 * What the agent is writing under the last message: its reply so far, drawn as its message will be, and under it the line
 * it thinks about, each new one rolling into place while a line still being written grows where it stands. Words that
 * follow take the place of that line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    thought: string;
    reply: ChatAgentTextData["blocks"];
}>();

// ----------[ State ]----------

const thoughtNumber = ref(0);
const written = useTemplateRef<HTMLElement>("written");
let writtenHeight = 0;

// ----------[ Watchers ]----------

watch(() => props.thought, rollToNew);

// ----------[ Lifecycle ]----------

onBeforeUpdate(noteHeight);

// ----------[ Methods ]----------

function noteHeight(): void {
    writtenHeight = written.value?.offsetHeight ?? 0;
}

function fadeWhereItStands(line: Element): void {
    if (line instanceof HTMLElement) line.style.top = `${writtenHeight}px`;
}

function rollToNew(thought: string, before: string): void {
    if (!thought.startsWith(before)) thoughtNumber.value += 1;
}
</script>

<template>
    <ChatBubble :is-own="false" class="relative">
        <template v-if="reply.length > 0">
            <div ref="written" data-chat-reply>
                <TextBlocks :blocks="reply" is-growing />
            </div>
        </template>
        <Transition name="thinking" @before-leave="fadeWhereItStands">
            <div v-if="thought" class="flex flex-col gap-0.5" :class="{ 'pt-2': reply.length > 0 }">
                <span class="text-badge font-medium text-text-3" data-chat-thinking>{{ label }}</span>
                <div class="overflow-hidden" role="status">
                    <RollTransition>
                        <p
                            :key="thoughtNumber"
                            class="text-shimmer text-body break-words"
                            data-chat-thought
                            v-text="thought"
                        />
                    </RollTransition>
                </div>
            </div>
        </Transition>
    </ChatBubble>
</template>

<style>
.thinking-enter-active,
.thinking-leave-active {
    transition: opacity 180ms ease;
}

.thinking-leave-active {
    position: absolute;
    inset-inline: 0;
}

.thinking-enter-from,
.thinking-leave-to {
    opacity: 0;
}
</style>
