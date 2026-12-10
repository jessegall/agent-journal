<script setup lang="ts">
import { useAppContext } from "@shared/appContext";
import { router } from "@inertiajs/vue3";
import { computed, nextTick, onScopeDispose, ref, useTemplateRef, watch } from "vue";
import type { ComponentPublicInstance } from "vue";
import { visibleChatReads } from "../../composables/chatReadReceipts";
import { arrivalAnnouncement } from "../../composables/arrivalAnnouncement";
import { useChatTimeline } from "../../composables/useChatTimeline";
import { openedRecordOf, recordKey } from "../../recordPanel";
import { useSelectedAgent, useOpenSessionDialog } from "../../composables/useSelectedAgent";
import { useConversationIntents } from "../../composables/useConversationIntents";
import { panelContentOf } from "@shared/panelContents";
import { useChatSplit } from "../../composables/useChatSplit";
import { useHandOver } from "../../composables/useHandOver";
import { draftKey } from "../../composables/useMessageDrafts";
import type { AgentOptionData, ChatEntryData, TurnThinkingData } from "@generated/types/chat";
import type { ChatWindow } from "../../composables/useChatWindow";
import type { ChatScrollScopeData, DockCardEnvelope } from "@generated/types/chat";
import { scopedHistoryKey, useHistoryScope } from "@shared/scopedHistoryKey";
import type { ReplyTarget } from "../../composables/useConversationIntents";
import Button from "@components/button/Button.vue";
import TurnThinking from "./partials/TurnThinking.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { isRevealed } from "@shared/protectedView";
import { read as readRoute, newChat as newChatPage } from "@generated/routes/chat";
import { keyedPost } from "@shared/keyedPost";
import Composer from "./partials/Composer.vue";
import AgentItem from "./partials/AgentItem.vue";
import ChatStarting from "./partials/ChatStarting.vue";
import ProviderSessionRecovery from "./partials/ProviderSessionRecovery.vue";
import ChatSkeleton from "../../components/chat/ChatSkeleton.vue";
import { chatRuns } from "../../chatRuns";
import RecordPanel from "./partials/RecordPanel.vue";
import DockStack from "./partials/DockStack.vue";
import MessageList from "./partials/MessageList.vue";
import SessionForm from "./partials/SessionForm.vue";

/**
 * The chat: the chosen agent's conversation, what other domains suggest in the dock slot, the sources docked in the
 * conversation and the composer, with the agent named above it. A chat with no session offers the start picker in the
 * composer's place. Group chats are hidden for now.
 */
const props = defineProps<{
    chat: ChatWindow;
    protectedProp: string;
    // The prop of this chat's unread count: marking messages read reads only it again.
    unreadProp: string;
    thinking?: TurnThinkingData[];
    editorWorkingVersion?: number;
    editorPlacement?: string;
    editorRecord?: string;
    // The chat's own slot of scroll scopes, and what its messages are read again on: by default the page's main chat,
    // whose messages follow their own live event.
    timelineSlot?: string;
    messagesChangedOn?: object;
}>();

const { viewer } = useAppContext();

// The thinking of this chat's turns, oldest first, so the newest thinks just above the composer.
const thinkingInChat = computed(() => [...(props.thinking ?? [])].reverse());
const conversation = computed(() => props.chat.conversation);

/**
 * The agent whose session controls show: the one chosen from the roster, else the chat's own agent, else the first
 * agent in it. Each agent keeps its own controls, keyed by its id and session generation; a chat with no agent has
 * none.
 */
const selectedAgentId = ref<string | null>(null);
const agentIdsInChat = computed(() =>
    (conversation.value?.participants ?? [])
        .filter((member) => member.actor.startsWith("agent:"))
        .map((member) => member.actor.slice("agent:".length)),
);
// The owner removes a chat from its agent's menu once the session stopped.
const removal = computed(() =>
    viewer.value.type === "owner" && conversation.value
        ? { inboxId: conversation.value.inboxId, agentIds: agentIdsInChat.value }
        : null,
);
const selectedStore = computed(() => {
    const userId = viewer.value.id;

    return conversation.value === undefined || userId === undefined
        ? undefined
        : useSelectedAgent(userId, conversation.value.inboxId);
});

// Each chat shows the agent last chosen there in this tab; one removed from the chat is forgotten and drops its controls.
watch(
    [selectedStore, agentIdsInChat],
    ([store, ids]) => {
        const kept = store?.read() ?? null;

        if (kept !== null && !ids.includes(kept)) {
            store?.forget();
        }

        selectedAgentId.value = kept !== null && ids.includes(kept) ? kept : null;
    },
    { immediate: true },
);

const selected = computed(() => {
    const ids = agentIdsInChat.value;
    const wanted =
        selectedAgentId.value !== null && ids.includes(selectedAgentId.value)
            ? selectedAgentId.value
            : (conversation.value?.agentId ?? ids[0]);

    return props.chat.selectedAgents.find((agent) => agent.id === wanted);
});
// The chosen agent while its status offers to stop its turn: the composer then shows Stop beside Send.
// While the chosen agent starts, the user's last messages wait under their bubble for it.
const startWait = computed(() =>
    selected.value?.status.sessionStatus === "starting" ? `Waiting for ${selected.value.name} to start` : null,
);
const key = computed(() => {
    const userId = viewer.value.id;

    return conversation.value === undefined || userId === undefined
        ? undefined
        : draftKey(userId, conversation.value.inboxId);
});
const historyScope = useHistoryScope();

// The dock remembers its folds per viewer, authority, project, inbox and slot, and is drawn anew when any of them moves.
function dockKeyOf(scope: ChatScrollScopeData): string {
    return scopedHistoryKey(historyScope.value, "dock", scope.inboxId, scope.slot);
}

const replyingTo = ref<ReplyTarget | null>(null);
// The chosen agent's Switch driver dialog, opened from its chat list; it comes back after a chat switch or a reload.
const switchDialog = computed(() =>
    selected.value === undefined || viewer.value.id === undefined
        ? undefined
        : useOpenSessionDialog(viewer.value.id, selected.value.id),
);
// Technical details, open at a line or at its top; the panel reads the agent's log only once it opens.
const isSwitchOpen = ref(switchDialog.value?.read() === "switch");

function openSwitch(): void {
    isSwitchOpen.value = true;
    switchDialog.value?.keep("switch");
}

function closeSwitch(): void {
    isSwitchOpen.value = false;
    switchDialog.value?.forget();
}

/**
 * How many times the shown chat's messages changed while it was open.
 */
const messageChanges = ref(0);
const stopMessageChanges = router.on("live", (event) => {
    if (event.detail.props.includes("latestChatMessageId")) messageChanges.value++;
});
onScopeDispose(stopMessageChanges);

/**
 * This view's own entries of the chat, merged by id in order, and paged back on request.
 */
const timeline = useChatTimeline(
    conversation,
    props.timelineSlot ?? "main",
    () => props.editorPlacement,
    () => props.editorRecord,
    announceNewEntries,
    (entries) => owner.value?.settle(entries),
    () => props.messagesChangedOn ?? messageChanges.value,
);

const messageList = useTemplateRef<InstanceType<typeof MessageList>>("messageList");
watch(
    () => messageList.value?.historyScroll,
    (scroll) => (timeline.scroller.value = scroll ?? null),
);

const paneElement = useTemplateRef<HTMLElement>("paneElement");

// After the user ended the agent's session, the keyboard continues in the composer.
/**
 * Answers a message: the composer quotes it and takes the focus, so the reply can be typed at once.
 */
function startReply(target: ReplyTarget): void {
    replyingTo.value = target;
    focusComposer();
}

function focusComposer(): void {
    void nextTick(() => paneElement.value?.querySelector<HTMLElement>('[aria-label="Composer"] textarea')?.focus());
}

// A room the viewer lost takes the focus with it: the keyboard continues from the chat list's trigger.
watch(timeline.accessEnded, (ended) => {
    if (ended) {
        void nextTick(() => document.querySelector<HTMLElement>("[data-chat-list-trigger]")?.focus());
    }
});

/**
 * The owner of the user's sends in this conversation, the same one Home and Chat's page share.
 */
const owner = computed(() => (key.value === undefined ? undefined : useConversationIntents(key.value)));
const shownItems = computed(() => owner.value?.rows(timeline.entries.value) ?? []);
const pending = computed(() => shownItems.value.flatMap((item) => (item.kind === "intent" ? [item.intent] : [])));
const refused = computed(() =>
    (owner.value?.recoveryEntries() ?? []).map((entry) => ({
        entry,
        reason: owner.value?.refusalOf(entry.intentKey) ?? "",
    })),
);

// A chat with no message yet, none sent nor refused: its composer stands in the middle until the first message, with
// only the start's own log above it.
const isEmptyChat = computed(
    () => timeline.entries.value.length === 0 && pending.value.length === 0 && refused.value.length === 0,
);

// A new chat shows its starting screen while its agent starts, before anything is written in it: once the owner wrote,
// the conversation shows instead, however the start goes on.
const startsChat = computed(() => {
    const state = selected.value?.status.sessionStatus;

    return (
        isEmptyChat.value && timeline.ready.value && (state === "starting" || state === "failed" || state === "refused")
    );
});
const runs = computed(() =>
    chatRuns(conversation.value?.debugLines ?? [], selected.value?.status.sessionStatus ?? "idle"),
);

watch([startsChat, () => conversation.value?.inboxId], ([starting, inbox], [wasStarting, previous]) => {
    if (!starting && wasStarting && inbox === previous) {
        focusComposer();
    }
});

// Every chat that is shown, opened from the list, from a tab or just started, gives its composer the focus at once.
watch(
    () => conversation.value?.inboxId,
    (inbox) => {
        if (inbox !== undefined && !startsChat.value) {
            focusComposer();
        }
    },
    { immediate: true },
);

const composerView = useTemplateRef<ComponentPublicInstance>("composerView");

// The first message moves the composer from the middle of the empty chat down to its place: it slides there.
watch(
    isEmptyChat,
    (isEmpty, wasEmpty) => {
        const composer = composerView.value?.$el as HTMLElement | undefined;

        if (isEmpty || !wasEmpty || composer === undefined) {
            return;
        }

        const centeredTop = composer.getBoundingClientRect().top;
        void nextTick(() => slideFrom(composer, centeredTop));
    },
    { flush: "pre" },
);

/**
 * Moves the element back to where it stood, then lets it glide to its new place; with reduced motion it simply jumps.
 */
function slideFrom(element: HTMLElement, previousTop: number): void {
    const distance = previousTop - element.getBoundingClientRect().top;

    if (distance === 0 || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        return;
    }

    element.animate([{ transform: `translateY(${distance}px)` }, { transform: "translateY(0)" }], {
        duration: 360,
        easing: "cubic-bezier(0.2, 0, 0, 1)",
    });
}

/**
 * The record a chat mark opens in its dialog: the one the user clicked, following its newest card.
 */
const selectedRecord = ref<string | null>(null);
const panelCards = computed(() =>
    timeline.entries.value.flatMap((entry) => (entry.event === undefined ? [] : [entry.event])),
);
const openedRecord = computed(() => openedRecordOf(panelCards.value, selectedRecord.value));
const openedEntry = computed(
    () =>
        timeline.entries.value.findLast(
            (entry) => entry.event !== undefined && recordKey(entry.event) === selectedRecord.value,
        ) ?? null,
);

const split = useChatSplit();

/**
 * A record whose type shows in a side panel, such as a document, opens beside the chat; any other opens in the
 * chat's record panel.
 */
function openRecord(card: DockCardEnvelope): void {
    if (panelContentOf(card.source.type) !== null) {
        split.open({ recordType: card.source.type, recordKey: card.source.id, label: card.accessibleName });

        return;
    }

    selectedRecord.value = recordKey(card);
}

function closeRecord(): void {
    selectedRecord.value = null;
}

// A read that returned the user's own sends settles them.
watch(timeline.entries, (entries) => owner.value?.settle(entries));
watch(
    () => owner.value?.confirmedIds(),
    (ids) => (timeline.receiptIds.value = ids ?? []),
);

// A message waiting for this chat's agent, a handed record or a new chat's first message, is sent once the chat opens.
const handOver = useHandOver();
watch(
    [owner, () => selected.value?.id ?? null],
    ([sender, agentId]) => {
        const opened = conversation.value;

        if (sender === undefined || opened === undefined || key.value === undefined) {
            return;
        }

        const handed = handOver.takeFor(agentId);

        if (handed === null) {
            return;
        }

        sender.submit(
            sender.beginSend({
                draftKey: key.value,
                text: handed.text,
                agent: handed.agentId,
                expectedSessionId: opened.sessionId,
                inboxId: opened.inboxId,
            }),
            props.protectedProp,
        );
    },
    { immediate: true },
);

/**
 * Each new message or question by someone else, announced once in the polite region; a chat opened afresh starts quiet.
 */
const arrival = ref<string | null>(null);
function freshAnnouncer(): ReturnType<typeof arrivalAnnouncement> {
    return arrivalAnnouncement(
        () => conversation.value?.viewer ?? "",
        () => conversation.value?.inboxId,
    );
}

let announceArrivals = freshAnnouncer();
watch(
    () => conversation.value?.inboxId,
    () => (announceArrivals = freshAnnouncer()),
);
watch(timeline.ready, (ready) => {
    if (ready) announceArrivals(timeline.entries.value);
});
function announceNewEntries(entries: ChatEntryData[]): void {
    const announcement = announceArrivals(entries);

    if (announcement !== null) {
        arrival.value = announcement;
    }
}
const unreadShown = ref<string[]>([]);

/**
 * Marks the messages by others this view shows as read by the viewer alone; acknowledging one already read changes
 * nothing. It runs when the user opens the conversation, and when a message arrives or the page comes back into view
 * while the user can see it.
 */
function readShown(): void {
    const shown = conversation.value;

    if (shown === undefined || unreadShown.value.length === 0) {
        return;
    }

    const read = visibleChatReads(shown.viewer, shown.inboxId, unreadShown.value);
    if (read.ids.length === 0) return;

    router.post(
        readRoute().url,
        {
            inboxId: shown.inboxId,
            messageIds: read.ids,
            agent: shown.agentId,
        },
        {
            async: true,
            only: [props.unreadProp],
            preserveScroll: true,
            preserveState: true,
            onFinish: read.finish,
        },
    );
}

/**
 * Whether an authorized read that included this chat's prop answered; until then the conversation stays hidden.
 */
const isShown = computed(
    () =>
        !timeline.accessEnded.value &&
        isRevealed(props.protectedProp) &&
        (props.editorRecord === undefined || props.editorPlacement !== undefined),
);

function observeUnread(ids: string[]): void {
    unreadShown.value = ids;
    if (isShown.value && document.visibilityState === "visible") readShown();
}

watch(
    () => conversation.value?.inboxId,
    () => (replyingTo.value = null),
);
</script>

<template>
    <section
        ref="paneElement"
        class="@container flex h-full min-h-0 flex-col gap-2 px-[clamp(16px,4%,24px)]"
        aria-label="Chat"
    >
        <template v-if="isSwitchOpen && selected">
            <SessionForm :key="selected.id" :agent="selected" @close="closeSwitch" />
        </template>
        <template v-if="chat.addAccountAddress">
            <section class="relative flex-1" aria-label="No accounts yet">
                <EmptyState
                    fill
                    icon="accounts"
                    title="No accounts yet"
                    text="Agents run on an account. Add one so they can start work."
                >
                    <Button variant="primary" :href="chat.addAccountAddress">Add account</Button>
                </EmptyState>
            </section>
        </template>
        <template v-else-if="conversation && key">
            <template v-if="isShown">
                <Transition name="chat-handover" mode="out-in">
                    <ChatStarting
                        v-if="startsChat && selected"
                        :key="conversation.inboxId"
                        :agent="selected"
                        :lines="conversation.debugLines"
                    />
                    <div
                        v-else
                        :key="`chat-${conversation.inboxId}`"
                        class="flex min-h-0 flex-col gap-2"
                        :class="isEmptyChat ? 'mt-auto' : 'flex-1'"
                        data-chat-shown
                    >
                        <template
                            v-if="timeline.scope.value && timeline.ready.value && (!isEmptyChat || runs.length > 0)"
                        >
                            <MessageList
                                ref="messageList"
                                :render-key="owner?.renderKey"
                                :key="timeline.scope.value.history"
                                :scroll-data="timeline.scope.value.history"
                                :scroll-params="timeline.parameters.value"
                                :anchored="timeline.anchored.value"
                                :restore="timeline.restore.value"
                                :showing-newer="timeline.showingNewer.value"
                                :runs="runs"
                                :entries="timeline.entries.value"
                                :pending="pending"
                                :refused="refused"
                                :viewer="conversation.viewer"
                                :conversation-prop="protectedProp"
                                :inbox-id="conversation.inboxId"
                                :start-wait="startWait"
                                :addressee-name="selected?.name ?? 'the chat'"
                                @reply="startReply"
                                @seen="observeUnread"
                                @position="timeline.keepPosition"
                                @older="timeline.older"
                                @latest="timeline.latest"
                                @confirm-again="(intent) => owner?.retry(intent, protectedProp)"
                                @restore="(intentKey) => owner?.restore(intentKey)"
                                @discard="(intentKey) => owner?.discardRecovery(intentKey)"
                                @open-record="openRecord"
                            />
                        </template>
                        <template v-for="turn in thinkingInChat" :key="turn.turnId">
                            <TurnThinking :thinking="turn" />
                        </template>
                        <template v-if="selected">
                            <ProviderSessionRecovery :agent="selected" />
                        </template>
                        <Button v-if="timeline.failed.value" variant="bordered" @click="timeline.retry">
                            Retry messages
                        </Button>
                        <template v-if="openedRecord !== null">
                            <RecordPanel
                                :card="openedRecord"
                                :at="openedEntry?.createdAt"
                                :by="openedEntry?.authorLabel"
                                @close="closeRecord"
                            />
                        </template>
                        <p role="status" aria-live="polite" class="sr-only">
                            {{ owner?.announcement.value }} {{ arrival }}
                        </p>
                        <DockStack
                            v-if="timeline.scope.value"
                            :key="`${timeline.scope.value.dock}${dockKeyOf(timeline.scope.value)}`"
                            :history-key="dockKeyOf(timeline.scope.value)"
                            :scope="timeline.scope.value"
                            :refresh-on="conversation"
                            @expired="timeline.retire"
                            @refused="timeline.deny"
                        />
                    </div>
                </Transition>
                <!-- While the start's steps play they stand alone; the composer comes once the start is done. -->
                <template v-if="!startsChat">
                    <Composer
                        ref="composerView"
                        :class="{ 'mb-auto': isEmptyChat && !selected }"
                        :draft-key="key"
                        :agent="agentIdsInChat.length === 1 ? (selected?.id ?? null) : null"
                        :addressee-name="selected?.name ?? null"
                        :session-id="conversation.sessionId"
                        :inbox-id="conversation.inboxId"
                        :replying-to="replyingTo"
                        :editor-working-version="editorWorkingVersion"
                        :conversation-prop="protectedProp"
                        @replied="replyingTo = null"
                        @cancel-reply="replyingTo = null"
                    />
                </template>
                <!-- The agent's status and name sit under the composer, so chat marks never push them. -->
                <template v-if="selected && !startsChat">
                    <AgentItem
                        class="-mt-4 pb-1.5"
                        :class="{ 'mb-auto': isEmptyChat }"
                        :agent="selected"
                        :is-menu-only="isEmptyChat"
                        :inbox-id="conversation.inboxId"
                        :seed="conversation.runningCommand"
                        :removal="removal"
                        @switch-driver="openSwitch"
                        @session-ended="focusComposer"
                    />
                </template>
            </template>
            <template v-else>
                <ChatSkeleton />
            </template>
        </template>
        <template v-else>
            <section class="relative flex-1" aria-label="No chats yet">
                <EmptyState
                    fill
                    icon="speech"
                    title="No chats yet"
                    text="Start a chat to talk with an agent."
                    data-no-chats
                >
                    <Button variant="primary" :href="newChatPage()" data-start-new-chat>Start a new chat</Button>
                </EmptyState>
            </section>
        </template>
    </section>
</template>

<style scoped>
/* Home v6 step 39: the starting screen fades out rising 4 px, then the chat fades in; none with reduced motion. */
.chat-handover-leave-active {
    transition:
        opacity 240ms ease,
        transform 240ms ease;
}

.chat-handover-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}

.chat-handover-enter-active {
    transition: opacity 320ms ease;
}

.chat-handover-enter-from {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .chat-handover-leave-active,
    .chat-handover-enter-active {
        transition: none;
    }
}
</style>
