<script setup lang="ts">
import { useHttp } from "@inertiajs/vue3";
import { computed, onMounted, provide, ref, useTemplateRef, watch } from "vue";
import { translate } from "@shared/translate";
import IconText from "@components/text/IconText.vue";
import { useFileDrop } from "@shared/useFileDrop";
import { useAgentText } from "../composables/useAgentText";
import { useAgentActivity } from "../composables/useAgentActivity";
import { useChatEntries } from "../composables/useChatEntries";
import { useChatTurns } from "../composables/useChatTurns";
import { useChatWriting } from "../composables/useChatWriting";
import { useAgentMessageStates } from "../composables/useAgentMessageStates";
import { useChildStates } from "../composables/useChildStates";
import { useStartShow } from "../composables/useStartShow";
import { isOthersMessage, type ChatEntry } from "../chatEntries";
import { mayWriteInChat, quoteInChat } from "../chatWriting";
import AgentStarts from "../components/start/AgentStarts.vue";
import ChatWriting from "../components/form/ChatWriting.vue";
import ChatMarksAbove from "../components/conversation/ChatMarksAbove.vue";
import ChatTurnList from "../components/conversation/ChatTurnList.vue";
import { open as openedChat } from "@generated/routes/chats";
import type { AgentStartsData, ChatShowPage, StartedAgentStateData } from "@generated/types/chat";

/**
 * The conversation of one chat in any page or panel: its messages and marks in order, following the newest, with the
 * composer and the agent's line under them. A message that was not sent returns to the composer when that is still
 * untouched, and waits beside it otherwise.
 */

// ----------[ Setup ]----------

const props = defineProps<
    Pick<
        ChatShowPage,
        | "conversation"
        | "entries"
        | "newestEntries"
        | "agentBar"
        | "agentTurn"
        | "agentMenu"
        | "agentUsage"
        | "agentActivity"
        | "agentText"
        | "agentStarts"
        | "connection"
        | "dock"
        | "agentMessageStates"
        | "missedReplies"
        | "childStates"
    > &
        Partial<Pick<ChatShowPage, "wordsOffers" | "messageExtensions">>
>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    arrive: [entries: ChatEntry[]];
    send: [];
    startShow: [isAlone: boolean];
}>();

const NO_STATES: StartedAgentStateData[] = [];

// ----------[ State ]----------

let toldIds: ReadonlySet<string> = new Set();
const writingBox = useTemplateRef<InstanceType<typeof ChatWriting>>("writingBox");

// ----------[ Composables ]----------

const opening = useHttp({});
const list = useChatEntries(props, () => text.reply.value.length > 0);
const { shownEntries, arrivedIds, changeMessage } = list;
const text = useAgentText(props, newestOthersIdOf);
const activity = useAgentActivity(props);

const writing = useChatWriting({
    props,
    entries: () => shownEntries.value,
    changeMessage,
    hasReply: () => text.reply.value.length > 0,
    focus: focusMessageBox,
    onSend: () => emit("send"),
});

const { isProcessing, send, sendUnsent, addFiles, takeReply, quoteText, saveChange } = writing;
const turns = useChatTurns({ props, list, text, writing });

const {
    dock: shownDock,
    missed,
    hasMissedArrived,
    readAll,
    isBlank,
    isAnswering,
    isFollowing,
    followAgain,
    goToNewest,
    showMessage,
    forgetNamed,
    toNewestLabel,
    areStartsInSight,
    openAtNewest,
} = turns;

const {
    shown: startShown,
    isShowing: isStartShowing,
    isAlone: isStartAlone,
    isFading: isStartFading,
} = useStartShow(startsToShow, () => props.conversation.key);

const { isFileAbove, dropEvents } = useFileDrop(addFiles);
const shownChildStates = useChildStates(() => props.childStates ?? NO_STATES);
const shownAgentMessageStates = useAgentMessageStates(() => props.agentMessageStates);

// ----------[ Watchers ]----------

watch(() => props.conversation.key, openChat);

watch(
    () => props.conversation.key,
    () => writingBox.value?.focus(),
);

watch([arrivedIds, isProcessing], tellOfArrivals);
watch(isStartAlone, tellOfStartShow, { immediate: true });

// ----------[ Lifecycle ]----------

provide(
    mayWriteInChat,
    computed(() => props.conversation.mayWrite),
);

provide(quoteInChat, quoteText);
onMounted(openChat);

// ----------[ Methods ]----------

function startsToShow(): AgentStartsData | null {
    return isAnswering.value ? null : props.agentStarts;
}

function tellOfStartShow(isAlone: boolean): void {
    emit("startShow", isAlone);
}

function newestOthersIdOf(): string | undefined {
    return shownEntries.value.findLast(isOthersMessage)?.id;
}

function writeMessage(): void {
    if (saveChange()) return;

    send(takeReply(), forgetNamed);

    if (isFollowing.value) void followAgain();
}

function tellOfArrivals(): void {
    if (isProcessing.value) return;

    const arrived = shownEntries.value.filter(({ id }) => arrivedIds.value.has(id) && !toldIds.has(id));

    toldIds = arrivedIds.value;

    if (arrived.length > 0) emit("arrive", arrived);
}

async function openChat(): Promise<void> {
    await openAtNewest();
    sendUnsent();
    void opening.post(openedChat(props.conversation.key).url);
}

function focusMessageBox(): void {
    writingBox.value?.focus();
}

// ----------[ Exports ]----------

defineExpose({
    focusMessageBox,
});
</script>

<template>
    <div
        class="@container relative flex h-full min-h-0 flex-1 flex-col gap-2 px-[clamp(12px,4%,24px)]"
        data-chat-conversation
        v-on="dropEvents"
    >
        <template v-if="isFileAbove">
            <div
                class="pointer-events-none absolute inset-2 z-(--z-strip) flex items-center justify-center rounded-field border-2 border-dashed border-border-2 bg-bg/85"
                data-file-drop
            >
                <IconText icon="file" :text="translate('chat.frontend.exports.conversation.drop_files')" />
            </div>
        </template>
        <ChatTurnList
            :turns="turns"
            :writing="writing"
            :conversation="conversation"
            :agent-bar="agentBar"
            :agent-message-states="shownAgentMessageStates"
            :child-states="shownChildStates"
            :connection="connection"
            :message-extensions="messageExtensions"
            :words-offers="wordsOffers"
            :class="isStartAlone ? 'invisible opacity-0' : 'opacity-100'"
            :is-start-showing="isStartShowing"
        />
        <template v-if="startShown">
            <div
                class="absolute inset-0 flex items-center justify-center px-[clamp(12px,4%,24px)] transition-opacity duration-[600ms]"
                :class="isStartFading ? 'pointer-events-none opacity-0' : 'opacity-100'"
                data-chat-start-show
            >
                <div class="w-full max-w-[460px]"><AgentStarts :starts="startShown" /></div>
            </div>
        </template>
        <div
            class="relative flex flex-col gap-1.5 pb-1.5 transition-opacity duration-[600ms]"
            :class="isStartAlone ? 'invisible opacity-0' : 'opacity-100'"
            data-chat-footer
        >
            <ChatMarksAbove
                :dock="shownDock"
                :missed="missed"
                :has-missed-arrived="hasMissedArrived"
                :is-blank="isBlank"
                :is-at-newest="isFollowing"
                :to-newest-label="toNewestLabel"
                @show="showMessage"
                @newest="goToNewest"
                @read-all="readAll"
                @emptied="focusMessageBox"
            />
            <ChatWriting
                ref="writingBox"
                :writing="writing"
                :conversation="conversation"
                :connection="connection"
                :words-offers="wordsOffers"
                :agent-bar="agentBar"
                :agent-menu="agentMenu"
                :agent-usage="agentUsage"
                :activity="activity"
                :is-start-in-sight="areStartsInSight"
                @send="writeMessage"
            />
        </div>
    </div>
</template>
