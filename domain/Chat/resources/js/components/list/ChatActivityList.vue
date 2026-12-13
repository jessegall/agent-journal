<script setup lang="ts">
import LoadedList from "@components/list/LoadedList.vue";
import ChatActivityItem from "./ChatActivityItem.vue";
import type { ChatActivityData, ChatPanelData } from "@generated/types/chat";

/**
 * The tools or subagents a chat's agent used, the newest first: each with its icon, its tool and what it was given,
 * opening to its whole input and output as JSON that folds open and shut.
 */

// ----------[ Setup ]----------

defineProps<{
    lines: ChatActivityData[] | undefined;
    empty: ChatPanelData["emptyNotice"];
    inputLabel: string;
    outputLabel: string;
    noOutputText: string;
    isOpenByDefault?: boolean;
}>();
</script>

<template>
    <LoadedList v-slot="{ items }" :items="lines" :empty="empty">
        <ol data-chat-activity>
            <template v-for="line in items" :key="line.key">
                <ChatActivityItem
                    :is-open-by-default="isOpenByDefault"
                    :line="line"
                    :input-label="inputLabel"
                    :output-label="outputLabel"
                    :no-output-text="noOutputText"
                />
            </template>
        </ol>
    </LoadedList>
</template>
