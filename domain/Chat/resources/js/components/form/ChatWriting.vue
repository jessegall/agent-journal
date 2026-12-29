<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { ChatShowPage } from "@generated/types/chat";
import type { useAgentActivity } from "../../composables/useAgentActivity";
import type { ChatWritingState } from "../../composables/useChatWriting";
import ChatArchived from "../conversation/ChatArchived.vue";
import ChatEnding from "../conversation/ChatEnding.vue";
import WordsOffers from "../conversation/WordsOffers.vue";
import ChatAgentLine from "../layout/ChatAgentLine.vue";
import ChatComposer from "./ChatComposer.vue";

/**
 * The bottom of a chat: the message box with what its words offer, and the agent's line under it. A chat that ended shows
 * how it ended in their place, one in the archive says so with the way out, and one the reader only reads along in has no
 * message box.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Pick<ChatShowPage, "conversation" | "agentMenu" | "agentUsage" | "connection"> &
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
    shownBar,
    shownStop,
    shownTurn,
    typedWords,
    hasUnkeptFiles,
    isUploading,
    stopTurn,
} = props.writing;

// ----------[ Computed ]----------

const part = computed(() => {
    if (props.connection?.ending) {
        return "ending";
    }

    if (props.conversation.unarchive) {
        return "archived";
    }

    return props.conversation.mayWrite ? "writing" : "reading";
});

// ----------[ Exports ]----------

defineExpose({
    focus: () => composer.value?.focus(),
});
</script>

<template>
    <span v-if="hasUnkeptFiles" data-unsaved hidden />
    <span v-if="isUploading" data-on-its-way hidden />
    <SwitchCase :value="part">
        <template #ending>
            <ChatEnding v-if="connection?.ending" :ending="connection.ending" />
        </template>
        <template #archived>
            <ChatArchived v-if="conversation.unarchive" :unarchive="conversation.unarchive" />
        </template>
        <template #writing>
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
                data-draft-kept
                @send="emit('send')"
                @cancel-reply="replyingTo = null"
                @cancel-edit="endEdit"
                @edit-last="editLast"
                @stop="stopTurn"
            />
        </template>
    </SwitchCase>
    <template v-if="part !== 'ending'">
        <ChatAgentLine
            :bar="shownBar"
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
