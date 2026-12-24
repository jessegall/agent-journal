<script setup lang="ts">
import { router, useForm, useHttp } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, provide, ref, useTemplateRef, watch } from "vue";
import { isBeingDeleted } from "@shared/askedActions";
import { translate } from "@shared/translate";
import PageScroll from "@components/list/PageScroll.vue";
import QuietLine from "@components/list/QuietLine.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import IconText from "@components/text/IconText.vue";
import { useFileDrop } from "@shared/useFileDrop";
import { useChatScroll } from "../composables/useChatScroll";
import { useAgentText } from "../composables/useAgentText";
import { useAgentActivity } from "../composables/useAgentActivity";
import AgentChangeLine from "../components/conversation/AgentChangeLine.vue";
import { turnToJoin } from "../components/conversation/turnEntries";
import { useChatMarks } from "../composables/useChatMarks";
import { useChatEntries } from "../composables/useChatEntries";
import { useDraft } from "../composables/useDraft";
import { useShownStarts } from "../composables/useShownStarts";
import { useStartShow } from "../composables/useStartShow";
import { useSendQueue } from "../composables/useSendQueue";
import { useMessageEdits } from "../composables/useMessageEdits";
import { useMessageReactions } from "../composables/useMessageReactions";
import { useMissedReplies } from "../composables/useMissedReplies";
import { isMessage, isOthersMessage, standsInChat, type ChatEntry } from "../chatEntries";
import { conversationKey, useConversationHost } from "../conversationHost";
import { newReplies } from "../newReplies";
import MissedReplies from "../components/conversation/MissedReplies.vue";
import AgentStarts from "../components/start/AgentStarts.vue";
import ChatAgentText from "../components/display/ChatAgentText.vue";
import { shownAgentBarOf } from "./shownAgentBar";
import ChatAgentLine from "../components/layout/ChatAgentLine.vue";
import ChatDock from "../components/dock/ChatDock.vue";
import ChatComposer from "../components/form/ChatComposer.vue";
import ChatRefusedMessage from "../components/form/ChatRefusedMessage.vue";
import ChatPendingMessage from "../components/list/ChatPendingMessage.vue";
import ChatTurn from "../components/conversation/ChatTurn.vue";
import ChatDivider from "../components/conversation/ChatDivider.vue";
import QuoteOffer from "../components/conversation/QuoteOffer.vue";
import { saidDraft, suggestionOf, type AutomationDraft } from "../components/automation/automationDraft";
import { automationFromMessage, pendingAutomationDraft } from "../openAutomation";
import { timeLineOf } from "../components/conversation/chatTimes";
import { automations as automationsPage, open as openedChat } from "@generated/routes/chats";
import type {
    AgentStartsData,
    ChatAutomationChoicesData,
    ChatMessageEntryData,
    ChatReplyData,
    ChatShowPage,
} from "@generated/types/chat";

/**
 * The conversation of one chat in any page or panel: its messages and marks in order, following the newest, with the
 * composer and the agent's line under them. A message that was not sent returns to the composer when that is still
 * untouched, and waits beside it otherwise.
 */

// ----------[ Types ]----------

type Turn = {
    entry: ChatEntry;
    marks: ChatEntry[];
    continuesRun: boolean;
    isNewest: boolean;
    showsName: boolean;
    timeLine: string | null;
};

// ----------[ Setup ]----------

const props = defineProps<
    Pick<
        ChatShowPage,
        | "conversation"
        | "entries"
        | "newestEntries"
        | "agentBar"
        | "agentStop"
        | "agentMenu"
        | "agentUsage"
        | "agentActivity"
        | "agentText"
        | "agentStarts"
        | "dock"
        | "agentMessageStates"
        | "missedReplies"
        | "subagentStates"
    > & { automationChoices?: ChatAutomationChoicesData | null }
>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    arrive: [entries: ChatEntry[]];
    send: [];
    startShow: [isAlone: boolean];
}>();

const SCROLL_BUFFER = 600;
const REPLY_TEXT_LENGTH = 140;

// ----------[ State ]----------

const replyingTo = ref<ChatReplyData | null>(null);
let toldIds: ReadonlySet<string> = new Set();
const messageLog = useTemplateRef<HTMLElement>("messageLog");
const composer = useTemplateRef<InstanceType<typeof ChatComposer>>("composer");
const entriesBox = useTemplateRef<HTMLElement>("entriesBox");
const startsBlock = useTemplateRef<HTMLElement>("startsBlock");

const opening = useHttp({});
const stopping = useForm({});

// ----------[ Composables ]----------

const { isWindow, nameOf } = useConversationHost();
const { entries, generation, arrivedIds, isAtEnd, changeMessage } = useChatEntries(props);
const shownEntries = computed(() => entries.value.filter((entry) => !isBeingDeleted(entry.id)));
const { thought, reply, writtenIds } = useAgentText(props, newestOthersIdOf);
const activity = useAgentActivity(props);
const queue = useSendQueue({
    chatKey: () => props.conversation.key,
    entries: () => shownEntries.value,
    changeMessage,
    editingKey: () => editingKey.value,
    hasReply: () => reply.value.length > 0,
    onSend: () => emit("send"),
});
const {
    body: draftBody,
    files: draftFiles,
    pendingHere: pending,
    refusedHere: refused,
    waitingHere,
    isProcessing,
    send,
    sendAgain,
    sendUnsent,
    dropRefused,
    refusedMessage,
} = queue;
const { editingKey, isEditing, startEdit, editLast, saveChange, endEdit } = useMessageEdits({
    chatKey: () => props.conversation.key,
    entries: () => shownEntries.value,
    changeMessage,
    body: draftBody,
    focus: focusMessageBox,
    queue,
});
const { react } = useMessageReactions(() => props.conversation, changeMessage, focusMessageBox);

const {
    shown: shownStarts,
    keptHeight,
    isInSight: areStartsInSight,
} = useShownStarts(
    () => props.agentStarts,
    isAnswering,
    () => props.conversation.key,
    entriesBox,
    startsBlock,
);

const {
    shown: startShown,
    isShowing: isStartShowing,
    isAlone: isStartAlone,
    isFading: isStartFading,
} = useStartShow(startsToShow, () => props.conversation.key);
const { isFileAbove, dropEvents } = useFileDrop(addFiles);

const {
    dock: shownDock,
    places: cardPlaces,
    joinedIds,
    startLooking,
    stopLooking,
    toggleCard,
    joinDone,
    openMark,
    readAgain,
} = useChatMarks({ props, entries: () => shownEntries.value, isAtEnd, messageLog, entriesBox });
const {
    isFollowing,
    followAgain,
    standAtNewest,
    goToNewest,
    forgetNamed,
    followReplyLine,
    showMessage,
    litId,
    toNewestLabel,
    fadeWhereItStands,
} = useChatScroll({
    chatKey: () => props.conversation.key,
    entryWindow: () => props.entries,
    entries: () => shownEntries.value,
    isAtEnd,
    messageLog,
    shownText: shownTextOf,
    joinedIds,
});

const {
    missed,
    hasArrived: hasMissedArrived,
    newIds,
    readAll,
} = useMissedReplies({
    chatKey: () => props.conversation.key,
    entries: () => shownEntries.value,
    missedReplies: () => props.missedReplies,
    list: messageLog,
});

provide(conversationKey, () => props.conversation.key);

provide(newReplies, newIds);

provide(automationFromMessage, openSaidDraft);

// ----------[ Computed ]----------

const canDraftAutomation = computed(() => props.conversation.mayWrite && !!props.automationChoices);
/** The stop of the agent, which counts as requested from the press on. */
const shownStop = computed(
    () => props.agentStop && { ...props.agentStop, isRequested: props.agentStop.isRequested || stopping.processing },
);
const shownAgentBar = computed(() => shownAgentBarOf(props.agentBar, shownStop.value));
const suggestedAutomation = computed(() => {
    const choices = props.automationChoices;

    return canDraftAutomation.value && choices && !isEditing.value && draftFiles.value.length === 0
        ? suggestionOf(draftBody.value, choices)
        : null;
});

const turns = computed(() => {
    const folded: Turn[] = [];
    const now = new Date();
    let previous: ChatEntry | undefined;
    let previousSpeaker: ChatEntry | undefined;
    const others = new Set(shownEntries.value.filter(isOthersMessage).map((entry) => entry.actorId));
    const hasSeveralOthers = others.size > 1;

    for (const entry of shownEntries.value) {
        const joined = turnToJoin(folded, entry);

        if (joined !== undefined) {
            joined.marks.push(entry);
        } else {
            const timeLine = timeLineOf(entry.at, previous?.at, now);

            folded.push({
                entry,
                marks: [entry],
                continuesRun: timeLine === null && isSameAuthorMessage(previous, entry),
                isNewest: entry.id === newestMessageId.value,
                showsName: isNewSpeaker(previousSpeaker, entry, hasSeveralOthers),
                timeLine,
            });
        }

        previous = entry;
        if (isOthersMessage(entry)) previousSpeaker = entry;
    }

    return folded;
});

/** The first message the agent did not take yet, which a change it has not run on yet stands above. */
const firstUntakenId = computed(() => {
    if (props.agentBar.change === null) return undefined;

    const agentId = props.agentBar.agent?.actorId;

    return turns.value.find(({ entry }) => isMessage(entry) && entry.actorId !== agentId && !entry.delivery.isRead)
        ?.entry.id;
});

/** Where the change stands when no message in the chat waits: above the one being sent, or else at the end. */
const changePlace = computed(() => {
    if (props.agentBar.change === null || firstUntakenId.value !== undefined) return null;

    return pending.value !== null && !pending.value.isUnderReply ? "pending" : "end";
});

const cardGroups = computed(() =>
    turns.value.map(({ marks }) => marks.filter(standsInChat)).filter((group) => group.length > 0),
);

const newestSubagentIds = computed(() => {
    if (!isAtEnd.value) return new Set<string>();

    const newest = shownEntries.value.flatMap((entry): [string, string][] =>
        entry.type === "subagent-message" ? [[entry.message.agentId, entry.id]] : [],
    );

    return new Set(new Map(newest).values());
});

const pendingTimeLine = computed(() => {
    if (pending.value === null) return null;

    const sentAt = new Date().toISOString();

    return timeLineOf(sentAt, shownEntries.value.at(-1)?.at, new Date());
});

const isBlank = computed(() => shownEntries.value.length === 0 && pending.value === null && refused.value.length === 0);
const newestMessageId = computed(() => shownEntries.value.findLast(isMessage)?.id);

// ----------[ Watchers ]----------

watch(() => props.conversation.key, openChat);
watch(generation, openAtNewest);

watch(
    () => props.conversation.key,
    () => composer.value?.focus(),
);

watch(cardGroups, joinDone, { immediate: true });
watch([arrivedIds, isProcessing], tellOfArrivals);
watch(isStartAlone, tellOfStartShow, { immediate: true });

// ----------[ Lifecycle ]----------

useDraft(() => props.conversation.key, draftBody);
onMounted(openChat);

// ----------[ Methods ]----------

/** Whether the agent has begun to think or answer. */
function isAnswering(): boolean {
    return thought.value !== "" || reply.value.length > 0;
}

/** The first start of the chat's agent, which plays from the first frame until the agent answers. */
function startsToShow(): AgentStartsData | null {
    return isAnswering() ? null : props.agentStarts;
}

/** Tells the page whether the start show stands alone, so it hides what stands around the chat too. */
function tellOfStartShow(isAlone: boolean): void {
    emit("startShow", isAlone);
}

function newestEntryIdOf(): string | undefined {
    return shownEntries.value.at(-1)?.id;
}

function shownTextOf(): string {
    return [
        newestEntryIdOf(),
        pending.value?.body,
        shownStarts.value?.starts.length,
        thought.value,
        reply.value.map(({ html, code }) => html ?? code?.code),
    ].join();
}

function newestOthersIdOf(): string | undefined {
    return shownEntries.value.findLast(isOthersMessage)?.id;
}

function addFiles(files: File[]): void {
    if (!props.conversation.mayWrite) return;

    draftFiles.value = [...draftFiles.value, ...files];
    composer.value?.focus();
}

function writeMessage(): void {
    if (saveChange()) return;

    send(replyingTo.value, forgetNamed);
    replyingTo.value = null;

    if (isFollowing.value) void followAgain();
}

function tellOfArrivals(): void {
    if (isProcessing.value) return;

    const arrived = shownEntries.value.filter(({ id }) => arrivedIds.value.has(id) && !toldIds.has(id));

    toldIds = arrivedIds.value;

    if (arrived.length > 0) emit("arrive", arrived);
}

function putBackRefused(key: string): void {
    const message = refusedMessage(key);

    if (message === undefined) return;

    draftBody.value = draftBody.value === "" ? message.body : `${draftBody.value}\n\n${message.body}`;
    draftFiles.value = [...draftFiles.value, ...message.files];
    replyingTo.value = replyingTo.value ?? message.replyTo;
    dropRefused(key);
    void nextTick(() => composer.value?.focus());
}

function stopTurn(): void {
    const stop = props.agentStop;

    if (!stop) return;

    stopping.post(stop.url, {
        only: isWindow ? [nameOf("agentStop"), nameOf("agentBar")] : [],
        async: isWindow,
        preserveScroll: true,
        preserveState: true,
    });
}

function replyTo(entry: ChatMessageEntryData): void {
    replyingTo.value = {
        id: entry.id,
        authorName: entry.author.name,
        text: readableTextOf(entry).replace(/\s+/g, " ").slice(0, REPLY_TEXT_LENGTH),
        isByViewer: entry.isByViewer,
    };
    void nextTick(() => composer.value?.focus());
}

function quote(entry: ChatMessageEntryData): void {
    addQuote(readableTextOf(entry));
}

/** The words of the message as the page shows them, without the marks of markdown; the viewer's own stay as typed. */
function readableTextOf(entry: ChatMessageEntryData): string {
    if (entry.isByViewer) return entry.text;

    const shown = document.querySelector<HTMLElement>(`#message-${entry.id} [data-message-text]`);

    return shown?.innerText.trim() || entry.text;
}

function quoteWords(messageId: string, words: string): void {
    const entry = messageOf(messageId);

    if (entry === undefined) return;

    addQuote(words);
    replyTo(entry);
}

function messageOf(messageId: string): ChatMessageEntryData | undefined {
    return shownEntries.value.filter(isMessage).find(({ id }) => id === messageId);
}

function automateWords(messageId: string, words: string): void {
    const entry = messageOf(messageId);

    if (entry !== undefined) openSaidDraft(words, entry.actorId);
}

function openSaidDraft(words: string, authorId: string): void {
    const author = props.automationChoices?.speakers.find(({ value }) => value === authorId);
    const draft = saidDraft(words, author?.value ?? null);

    if (draft !== null) openDraft(draft);
}

function openDraft(draft: AutomationDraft): void {
    if (canDraftAutomation.value) {
        pendingAutomationDraft.value = { place: `inbox:${props.conversation.key}`, draft };
        router.visit(automationsPage(props.conversation.key), { preserveScroll: true, preserveState: true });
    }
}

function openSuggestion(): void {
    const draft = suggestedAutomation.value;

    if (draft !== null) openDraft(draft);
}

function addQuote(text: string): void {
    const quoted = text
        .split("\n")
        .map((line) => `> ${line}`)
        .join("\n");
    draftBody.value = draftBody.value === "" ? `${quoted}\n\n` : `${draftBody.value}\n\n${quoted}\n\n`;
    void nextTick(() => composer.value?.focus());
}

function isNewSpeaker(previousSpeaker: ChatEntry | undefined, entry: ChatEntry, hasSeveralOthers: boolean): boolean {
    if (!isOthersMessage(entry)) return false;

    return previousSpeaker === undefined ? hasSeveralOthers : previousSpeaker.actorId !== entry.actorId;
}

function isSameAuthorMessage(previous: ChatEntry | undefined, entry: ChatEntry): boolean {
    return (
        previous !== undefined &&
        previous.type === "message" &&
        entry.type === "message" &&
        previous.actorId === entry.actorId
    );
}

function landsAnew(entry: ChatEntry): boolean {
    // A subagent that starts has a moment of its own.
    const isStart = entry.type === "subagent-message" && entry.message.type === "job";

    return arrivedIds.value.has(entry.id) && !writtenIds.value.has(entry.id) && !isStart;
}

function spaceBelow(index: number): string {
    const next = index + 1;

    if (isSubagentTurn(index) || isSubagentTurn(next)) return "mb-4";
    if (turns.value[index]?.entry.type !== "message") return "mb-6";

    return turns.value[next]?.continuesRun === true ? "mb-0" : "mb-2";
}

/** Whether the turn shows what an agent and its subagents wrote each other, whose branches span the space around it. */
function isSubagentTurn(index: number): boolean {
    return turns.value[index]?.entry.type === "subagent-message";
}

async function openAtNewest(): Promise<void> {
    stopLooking();
    await nextTick();
    standAtNewest();
    startLooking();
}

function isLit(turn: Turn): boolean {
    return turn.marks.some(({ id }) => id === litId.value);
}

async function openChat(): Promise<void> {
    await openAtNewest();
    sendUnsent();
    void opening.post(openedChat(props.conversation.key).url);
}

function focusMessageBox(): void {
    composer.value?.focus();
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
        <div
            ref="messageLog"
            class="chat-scroll relative min-h-0 flex-1 overflow-y-auto transition-opacity duration-[600ms]"
            :class="isStartAlone ? 'invisible opacity-0' : 'opacity-100'"
            role="log"
            aria-live="off"
            :aria-label="conversation.title"
            @click="followReplyLine"
        >
            <PageScroll
                :key="`${conversation.key}:${generation}`"
                :data="nameOf('entries')"
                :buffer="SCROLL_BUFFER"
                class="flex flex-col pt-[22px] pb-[18px]"
                :class="{ 'min-h-full': isBlank }"
                :style="keptHeight > 0 ? { minHeight: `${keptHeight}px` } : undefined"
            >
                <div ref="entriesBox" class="contents" data-chat-entries>
                    <template v-if="isBlank">
                        <div class="m-auto flex flex-col items-center gap-1 text-center">
                            <p class="text-empty text-text-2">{{ conversation.emptyText }}</p>
                        </div>
                    </template>
                    <template v-for="(turn, index) in turns" :key="turn.entry.id">
                        <template v-if="agentBar.change && turn.entry.id === firstUntakenId">
                            <AgentChangeLine class="mb-6" :change="agentBar.change" />
                        </template>
                        <template v-if="turn.timeLine">
                            <ChatDivider class="mb-6" :text="turn.timeLine" data-chat-time-line />
                        </template>
                        <div
                            class="relative flex flex-col gap-2"
                            :class="[
                                spaceBelow(index),
                                { 'chat-message-land': landsAnew(turn.entry), 'chat-message-lit': isLit(turn) },
                            ]"
                            data-turn
                        >
                            <ChatTurn
                                @open-mark="openMark"
                                :turn="turn"
                                :conversation="conversation"
                                :agent-message-states="agentMessageStates"
                                :subagent-states="subagentStates"
                                :newest-subagent-ids="newestSubagentIds"
                                :arrived-ids="arrivedIds"
                                :card-places="cardPlaces"
                                @toggle-card="toggleCard"
                                @read-again="readAgain"
                                @reply-to="replyTo"
                                @quote="quote"
                                @edit="startEdit"
                                @react="react"
                            />
                        </div>
                    </template>
                    <template v-if="agentBar.change && changePlace === 'pending'">
                        <AgentChangeLine class="mb-6" :change="agentBar.change" />
                    </template>
                    <template v-if="pending && !pending.isUnderReply">
                        <ChatPendingMessage
                            :text="pending.body"
                            :files="pending.files"
                            :reply-to="pending.replyTo"
                            :time-line="pendingTimeLine"
                            :is-first="shownEntries.length === 0"
                        />
                    </template>
                    <Transition name="turn-writing" @before-leave="fadeWhereItStands">
                        <div
                            v-if="thought || reply.length > 0"
                            class="flex flex-col"
                            :class="pending?.isUnderReply ? 'mb-2' : 'mb-9'"
                            data-turn-writing
                        >
                            <ChatAgentText :label="agentBar.thinkingLabel" :thought="thought" :reply="reply" />
                        </div>
                    </Transition>
                    <template v-if="agentBar.change && changePlace === 'end'">
                        <AgentChangeLine class="mb-6" :change="agentBar.change" />
                    </template>
                    <template v-if="pending?.isUnderReply">
                        <ChatPendingMessage
                            :text="pending.body"
                            :files="pending.files"
                            :reply-to="pending.replyTo"
                            :time-line="pendingTimeLine"
                            :is-first="false"
                        />
                    </template>
                    <template v-for="(message, index) in waitingHere" :key="`waiting-${index}`">
                        <ChatPendingMessage
                            :text="message.body"
                            :files="message.files"
                            :reply-to="message.replyTo"
                            :time-line="null"
                            :is-first="false"
                        />
                    </template>
                    <Transition name="agent-starts" @before-leave="fadeWhereItStands">
                        <div
                            v-if="shownStarts && !isStartShowing"
                            ref="startsBlock"
                            class="mb-9 w-full"
                            data-chat-starts
                        >
                            <AgentStarts :starts="shownStarts" />
                        </div>
                    </Transition>
                    <div
                        v-for="message in refused"
                        :key="message.sent.key"
                        class="mb-6 flex flex-col"
                        data-turn-refused
                    >
                        <ChatRefusedMessage
                            :text="message.sent.body"
                            :reason="message.reason"
                            @send-again="sendAgain(message.sent.key)"
                            @put-back="putBackRefused(message.sent.key)"
                            @discard="dropRefused(message.sent.key)"
                        />
                    </div>
                </div>
            </PageScroll>
            <template v-if="conversation.mayWrite">
                <QuoteOffer
                    :log="messageLog"
                    :offers-automation="canDraftAutomation"
                    @quote="quoteWords"
                    @automate="automateWords"
                />
            </template>
        </div>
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
            <template v-if="!isBlank && (!isFollowing || missed.length > 0)">
                <div class="pointer-events-none absolute inset-x-0 bottom-full z-(--z-strip) mb-4 flex justify-center">
                    <MissedReplies
                        v-if="missed.length > 0"
                        :replies="missed"
                        :has-arrived="hasMissedArrived"
                        :is-at-newest="isFollowing"
                        @show="showMessage"
                        @newest="goToNewest"
                        @read-all="readAll"
                    />
                    <SecondaryButton
                        v-else
                        size="small"
                        class="pointer-events-auto shadow-pop"
                        data-to-newest
                        @click="goToNewest"
                    >
                        <IconText icon="chevron-down" :text="toNewestLabel" />
                    </SecondaryButton>
                </div>
            </template>
            <ChatDock :key="shownDock.chatKey" :dock="shownDock" @emptied="composer?.focus()" />
            <template v-if="conversation.mayWrite">
                <QuietLine
                    v-if="suggestedAutomation"
                    icon="bolt"
                    :text="translate('chat.frontend.automations.make')"
                    class="mx-4"
                    data-make-automation
                    @click="openSuggestion"
                />
                <ChatComposer
                    ref="composer"
                    v-model="draftBody"
                    v-model:files="draftFiles"
                    :placeholder="conversation.composerPlaceholder"
                    :send-label="conversation.sendLabel"
                    :is-sending="false"
                    :reply-to="replyingTo"
                    :stop="shownStop"
                    @send="writeMessage"
                    :is-editing="isEditing"
                    @cancel-reply="replyingTo = null"
                    @cancel-edit="endEdit"
                    @edit-last="editLast"
                    @stop="stopTurn"
                />
            </template>
            <ChatAgentLine
                :bar="shownAgentBar"
                :activity="activity"
                :menu="agentMenu"
                :usage="agentUsage"
                :is-start-in-sight="areStartsInSight"
            />
        </div>
    </div>
</template>

<style>
.chat-scroll {
    overflow-anchor: none;
    scrollbar-width: none;
}

.chat-scroll::-webkit-scrollbar {
    display: none;
}

.turn-writing-enter-active,
.turn-writing-leave-active {
    transition:
        opacity 180ms ease,
        translate 320ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.turn-writing-leave-active {
    position: absolute;
}

.turn-writing-enter-from {
    opacity: 0;
    translate: 0 10px;
}

.turn-writing-leave-to {
    opacity: 0;
}

.agent-starts-enter-active,
.agent-starts-leave-active {
    transition: opacity 180ms ease;
}

.agent-starts-leave-active {
    position: absolute;
}

.agent-starts-enter-from,
.agent-starts-leave-to {
    opacity: 0;
}

/* The message a link went to: a wash behind it that stays a moment and then fades. */
.chat-message-lit::before {
    content: "";
    position: absolute;
    inset: -8px -10px;
    border-radius: 10px;
    background: color-mix(in srgb, var(--tone-work) 16%, transparent);
    pointer-events: none;
    animation: chat-message-lit 1600ms ease-in both;
}

@keyframes chat-message-lit {
    60% {
        opacity: 1;
    }
    to {
        opacity: 0;
    }
}

.chat-message-land {
    animation: chat-message-land 320ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

@keyframes chat-message-land {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
}
</style>
