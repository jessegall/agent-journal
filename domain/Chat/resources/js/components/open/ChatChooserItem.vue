<script setup lang="ts">
import NamingName from "@components/text/NamingName.vue";
import { computed } from "vue";
import { agentStateWords } from "@components/display/agentState";
import DriverMark from "@components/icon/DriverMark.vue";
import ListBoxOption from "@components/list/ListBoxOption.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import type { ChatTabData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * One chat to open: its agent's mark, its name with the words typed marked in it, its agent, how much the viewer has not
 * read and what the agent does.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    chat: ChatTabData;
    words: string;
}>();

const emit = defineEmits<{
    choose: [];
}>();

// ----------[ Computed ]----------

const state = computed(() => props.chat.displayStatus);

const tone = computed(() => {
    if (state.value === "waiting") return "text-tone-warn";

    return state.value === "working" ? "text-tone-work" : "text-text-3";
});
</script>

<template>
    <ListBoxOption :id="id" @choose="emit('choose')">
        <template #mark>
            <template v-if="chat.agent"><DriverMark :mark="chat.agent.mark" :size="12" /></template>
        </template>
        <span class="block truncate text-body font-medium text-text">
            <NamingName :is-naming="chat.isNaming"><HighlightedText :text="chat.label" :words="words" /></NamingName>
        </span>
        <template v-if="chat.agent">
            <span class="block truncate text-small text-text-3" v-text="chat.agent.name" />
        </template>
        <template #end>
            <UnreadBadge :count="chat.count" />
            <template v-if="state">
                <span class="inline-flex shrink-0 items-center gap-1.5 text-small" :class="tone" data-chat-state>
                    <span
                        aria-hidden="true"
                        class="size-1.5 rounded-full"
                        :class="state === 'idle' || state === 'offline' ? 'border border-current' : 'bg-current'"
                    />
                    {{ agentStateWords[state] }}
                </span>
            </template>
        </template>
    </ListBoxOption>
</template>
