<script setup lang="ts">
import { useTemplateRef } from "vue";
import type { ChatShowPage } from "@generated/types/chat";
import type { useAgentActivity } from "../../composables/useAgentActivity";
import type { ChatWritingState } from "../../composables/useChatWriting";
import ChatEnding from "../conversation/ChatEnding.vue";
import WordsOffers from "../conversation/WordsOffers.vue";
import ChatAgentLine from "../layout/ChatAgentLine.vue";
import ChatComposer from "./ChatComposer.vue";

/**
 * The bottom of a chat: the message box with what its words offer, and the agent's line under it. A chat that ended shows
 * how it ended in their place, and one the reader only reads along in has no message box.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Pick<ChatShowPage, "conversation" | "agentBar" | "agentMenu" | "agentUsage" | "connection"> &
        Partial<Pick<ChatShowPage, "wordsOffers">> & {
            writing: ChatWritingState;
            activity: ReturnType<typeof useAgentActivity>["value"];
            isStartInSight: boolean;
        }
>();

const emit = defineEmits<{
    send: [];
}>();

// ----------[ State ]----------

const composer = useTemplateRef<InstanceType<typeof ChatComposer>>("composer");

// ----------[ Composables ]----------

const {
    body,
    files,
    replyingTo,
    isEditing,
    editLast,
    endEdit,
    shownStop,
    shownTurn,
    typedWords,
    isDraftKept,
    hasUnsaved,
    stopTurn,
} = props.writing;

// ----------[ Exports ]----------

defineExpose({
    focus: () => composer.value?.focus(),
});
</script>

<template>
    <template v-if="connection?.ending">
        <ChatEnding :ending="connection.ending" />
    </template>
    <template v-else-if="conversation.mayWrite">
        <WordsOffers :offers="wordsOffers ?? []" :words="typedWords" :message="null" />
        <ChatComposer
            ref="composer"
            v-model="body"
            v-model:files="files"
            :placeholder="conversation.composerPlaceholder"
            :send-label="conversation.sendLabel"
            :is-sending="false"
            :reply-to="replyingTo"
            :stop="shownStop"
            :is-editing="isEditing"
            :data-draft-kept="isDraftKept || undefined"
            :data-unsaved="hasUnsaved || undefined"
            @send="emit('send')"
            @cancel-reply="replyingTo = null"
            @cancel-edit="endEdit"
            @edit-last="editLast"
            @stop="stopTurn"
        />
    </template>
    <template v-if="!connection?.ending">
        <ChatAgentLine
            :bar="agentBar"
            :turn="shownTurn"
            :activity="activity"
            :menu="agentMenu"
            :usage="agentUsage"
            :is-start-in-sight="isStartInSight"
            :work-options="connection?.workOptions"
            :work-settings="connection?.workSettings"
        />
    </template>
</template>
