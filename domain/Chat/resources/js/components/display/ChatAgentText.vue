<script setup lang="ts">
import { ref, watch } from "vue";
import TextBlocks from "@components/reader/TextBlocks.vue";
import ChatBubble from "./ChatBubble.vue";
import RollTransition from "./RollTransition.vue";
import type { ChatAgentTextData } from "@generated/types/chat";

/**
 * What the agent is writing under the last message: its reply so far, drawn as its message will be, or the line it thinks
 * about, each new one rolling into place while a line still being written grows where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    thought: string;
    reply: ChatAgentTextData["blocks"];
}>();

// ----------[ State ]----------

const thoughtNumber = ref(0);

// ----------[ Watchers ]----------

watch(() => props.thought, rollToNew);

// ----------[ Methods ]----------

function rollToNew(thought: string, before: string): void {
    if (!thought.startsWith(before)) thoughtNumber.value += 1;
}
</script>

<template>
    <ChatBubble :is-own="false" class="relative">
        <Transition name="writing">
            <template v-if="reply.length > 0">
                <div data-chat-reply>
                    <TextBlocks :blocks="reply" />
                </div>
            </template>
            <template v-else>
                <div class="flex flex-col gap-0.5">
                    <span class="text-badge font-medium text-text-3" data-chat-thinking>{{ label }}</span>
                    <div class="h-6 overflow-hidden" role="status">
                        <RollTransition>
                            <p
                                :key="thoughtNumber"
                                class="text-shimmer truncate text-body"
                                data-chat-thought
                                v-text="thought"
                            />
                        </RollTransition>
                    </div>
                </div>
            </template>
        </Transition>
    </ChatBubble>
</template>

<style>
.writing-enter-active,
.writing-leave-active {
    transition: opacity 180ms ease;
}

.writing-leave-active {
    position: absolute;
    inset: 0 0 auto;
}

.writing-enter-from,
.writing-leave-to {
    opacity: 0;
}
</style>
