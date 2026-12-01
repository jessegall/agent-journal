<script setup lang="ts">
import { useAppContext } from "@library/appContext";
import { router } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, onUnmounted, ref, useTemplateRef, watch } from "vue";
import type { ComponentPublicInstance } from "vue";
import { arrivalAnnouncement } from "../../../composables/arrivalAnnouncement";
import { useChatTimeline } from "../../../composables/useChatTimeline";
import { openedRecordOf, recordKey } from "../../../recordPanel";
import { useChosenAgent, useOpenSessionDialog } from "../../../composables/useChosenAgent";
import { useConversationIntents } from "../../../composables/useConversationIntents";
import { panelContentOf } from "@library/panelContents";
import { useChatSplit } from "../../../composables/useChatSplit";
import { useHandOver } from "../../../composables/useHandOver";
import { draftKey } from "../../../composables/useMessageDrafts";
import type { AgentOptionData, ChatData } from "@generated/types/chat";
import type { DockCardEnvelope } from "@library/dockCards";
import type { ReplyTarget } from "../../../composables/useConversationIntents";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import { isRevealed } from "@library/protectedView";
import { liveStage, retryLiveConnection } from "@library/liveConnection";
import { read as readRoute, retryDelivery as retryDeliveryRoute, newChat as newChatPage } from "@generated/routes/chat";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import Composer from "./Composer.vue";
import AgentRow from "./AgentRow.vue";
import AgentLogPanel from "./AgentLogPanel.vue";
import ChatStarting from "./ChatStarting.vue";
import { chatRuns } from "../../../chatRuns";
import VerifyingSessionCard from "./VerifyingSessionCard.vue";
import RecordPanel from "./RecordPanel.vue";
import DockStack from "./DockStack.vue";
import MessageList from "./MessageList.vue";
import SessionForm from "./SessionForm.vue";

/**
 * The chat: the chosen agent's conversation, what other domains suggest in the dock slot, the sources docked in the
 * conversation and the composer, with the agent named above it. A chat with no session offers the start picker in the
 * composer's place. Group chats are hidden for now.
 */
const props = defineProps<{
    chat: ChatData;
    loadMore: (token: string) => void;
    protectedProp: string;
}>();

const { viewer } = useAppContext();
const conversation = computed(() => props.chat.conversation);

/**
 * The agent whose session controls show: the one chosen from the roster, else the chat's own agent, else the first
 * agent in it. Each agent keeps its own controls, keyed by its id and session generation; a chat with no agent has
 * none.
 */
const chosenAgentId = ref<string | null>(null);
const agentIdsInChat = computed(() =>
    (conversation.value?.participants ?? [])
        .filter((member) => member.actor.startsWith("agent:"))
        .map((member) => member.actor.slice("agent:".length)),
);
const chosenStore = computed(() => {
    const userId = viewer.value.id;

    return conversation.value === undefined || userId === undefined
        ? undefined
        : useChosenAgent(userId, conversation.value.inboxId);
});

// Each chat shows the agent last chosen there in this tab; one removed from the chat is forgotten and drops its controls.
watch(
    [chosenStore, agentIdsInChat],
    ([store, ids]) => {
        const kept = store?.read() ?? null;

        if (kept !== null && !ids.includes(kept)) {
            store?.forget();
        }

        chosenAgentId.value = kept !== null && ids.includes(kept) ? kept : null;
    },
    { immediate: true },
);

const selected = computed(() => {
    const ids = agentIdsInChat.value;
    const wanted =
        chosenAgentId.value !== null && ids.includes(chosenAgentId.value)
            ? chosenAgentId.value
            : (conversation.value?.agentId ?? ids[0]);

    return props.chat.agents.find((agent) => agent.id === wanted);
});
// The chosen agent while its status offers to stop its turn: the composer then shows Stop beside Send.
const workingAgent = computed(() =>
    selected.value?.status.actions.some((action) => action.type === "interrupt") === true ? selected.value : null,
);
// While the chosen agent starts, the user's last messages wait under their bubble for it.
const startWait = computed(() =>
    selected.value?.status.sessionState === "starting" ? `Waiting for ${selected.value.name} to start` : null,
);
/**
 * Queues one of the user's messages that was not delivered again, once under a new request id; a stopped agent is
 * started for it, and its ticks walk again as the chat reads it.
 */
const retryRefusal = ref<string | null>(null);

function retryDelivery(messageId: string): void {
    const requestId = newRequestId();
    retryRefusal.value = null;
    keyedPost(
        retryDeliveryRoute().url,
        {
            messageId,
            agent: selected.value?.id ?? null,
            expectedSessionId: conversation.value?.sessionId ?? null,
        },
        requestId,
        {
            onAccepted: () => undefined,
            onRefused: (reason) => (retryRefusal.value = reason ?? "The message could not be queued again."),
            onUncertain: () => (retryRefusal.value = "We could not confirm the retry; the chat shows where it stands."),
        },
        [props.protectedProp],
    );
}
const key = computed(() => {
    const userId = viewer.value.id;

    return conversation.value === undefined || userId === undefined
        ? undefined
        : draftKey(userId, conversation.value.inboxId);
});
const replyingTo = ref<ReplyTarget | null>(null);
// The chosen agent's Switch driver dialog, opened from its chat list; it comes back after a chat switch or a reload.
const switchDialog = computed(() =>
    selected.value === undefined || viewer.value.id === undefined
        ? undefined
        : useOpenSessionDialog(viewer.value.id, selected.value.id),
);
// Technical details, open at a line or at its top; the panel reads the agent's log only once it opens.
const agentLogAt = ref<{ lineId: string | null } | null>(null);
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
 * This view's own entries of the chat, merged by id in order, and paged back on request.
 */
const timeline = useChatTimeline(conversation);

// A new chat shows its starting screen until the agent's first message arrives, also after the owner wrote first.
const startsChat = computed(() => {
    const state = selected.value?.status.sessionState;
    const hasAgentMessage = timeline.entries.value.some(
        (entry) => entry.type === "message" && entry.author !== conversation.value?.viewer,
    );

    return (
        !timeline.hasOlder.value &&
        !hasAgentMessage &&
        (state === "starting" || state === "verifying" || state === "failed" || state === "refused")
    );
});
const runs = computed(() =>
    chatRuns(conversation.value?.debugLines ?? [], selected.value?.status.sessionState ?? "idle"),
);

watch([startsChat, () => conversation.value?.inboxId], ([starting, inbox], [wasStarting, previous]) => {
    if (!starting && wasStarting && inbox === previous) {
        focusComposer();
    }
});

const paneElement = useTemplateRef<HTMLElement>("paneElement");

// After the user ended the agent's session, the keyboard continues in the composer.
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
const shownRows = computed(() => owner.value?.rows(timeline.entries.value) ?? []);
const pending = computed(() => shownRows.value.flatMap((row) => (row.kind === "intent" ? [row.intent] : [])));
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
function slideFrom(element: HTMLElement, formerTop: number): void {
    const distance = formerTop - element.getBoundingClientRect().top;

    if (distance === 0 || window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        return;
    }

    element.animate([{ transform: `translateY(${distance}px)` }, { transform: "translateY(0)" }], {
        duration: 360,
        easing: "cubic-bezier(0.2, 0, 0, 1)",
    });
}

/**
 * The record a chat event shows, open beside the chat: the one the user chose, else the newest that still runs, such
 * as a sequence on its way; it closes when it ends, and stays closed once the user closes it.
 */
const chosenRecord = ref<string | null>(null);
const closedRecords = ref<string[]>([]);
const panelCards = computed(() =>
    timeline.entries.value.flatMap((entry) => (entry.event === undefined ? [] : [entry.event])),
);
const openedRecord = computed(() => openedRecordOf(panelCards.value, chosenRecord.value, closedRecords.value));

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

    chosenRecord.value = recordKey(card);
}

function closeRecord(): void {
    const shown = openedRecord.value;
    chosenRecord.value = null;

    if (shown !== null) {
        closedRecords.value = [...closedRecords.value, recordKey(shown)];
    }
}

// A read that returned the user's own sends settles them.
watch(timeline.entries, () => owner.value?.settle());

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
    return arrivalAnnouncement(() => conversation.value?.viewer ?? "");
}

let announceArrivals = freshAnnouncer();
watch(
    () => conversation.value?.inboxId,
    () => (announceArrivals = freshAnnouncer()),
);
watch(timeline.entries, (entries) => {
    const said = announceArrivals(entries);

    if (said !== null) {
        arrival.value = said;
    }
});
const unreadShown = timeline.unreadShown;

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

    router.post(
        readRoute().url,
        {
            inboxId: shown.inboxId,
            messageIds: unreadShown.value,
            agent: shown.agentId,
        },
        { preserveScroll: true, preserveState: true },
    );
}

/**
 * Whether an authorized read that included this chat's prop answered; until then the conversation stays hidden.
 */
const isShown = computed(() => isRevealed(props.protectedProp));

let openedConversationId: string | undefined;

/**
 * Reads what the conversation shows once each time the user opens a conversation, when it is first shown; showing
 * the same conversation again after a reload reads nothing.
 */
function readOnOpen(): void {
    const id = conversation.value?.inboxId;

    if (!isShown.value || id === undefined || id === openedConversationId) {
        return;
    }

    openedConversationId = id;
    readShown();
}

onMounted(readOnOpen);

/**
 * Whether the user can see the page now: it is in view and its window has the focus.
 */
function isSeen(): boolean {
    return document.visibilityState === "visible" && document.hasFocus();
}

function readWhenSeen(): void {
    if (isShown.value && isSeen()) {
        readShown();
    }
}

watch(() => unreadShown.value.length, readWhenSeen);
onMounted(() => {
    window.addEventListener("focus", readWhenSeen);
    document.addEventListener("visibilitychange", readWhenSeen);
});
onUnmounted(() => {
    window.removeEventListener("focus", readWhenSeen);
    document.removeEventListener("visibilitychange", readWhenSeen);
});

watch(
    () => conversation.value?.inboxId,
    () => {
        replyingTo.value = null;
        readOnOpen();
    },
);
watch(isShown, readOnOpen);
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
                    icon="account"
                    title="No accounts yet"
                    text="Agents run on an account. Add a Claude Code or Codex account so they can start work."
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
                        @open="(lineId) => (agentLogAt = { lineId })"
                    />
                    <div
                        v-else
                        :key="`chat-${conversation.inboxId}`"
                        class="flex min-h-0 flex-col gap-2"
                        :class="isEmptyChat ? 'mt-auto' : 'flex-1'"
                        data-chat-shown
                    >
                        <MessageList
                            v-if="!isEmptyChat"
                            :key="conversation.inboxId"
                            :runs="runs"
                            :entries="timeline.entries.value"
                            :has-older="timeline.hasOlder.value"
                            :pending="pending"
                            :refused="refused"
                            :viewer="conversation.viewer"
                            :participants="conversation.participants"
                            :conversation-prop="protectedProp"
                            :inbox-id="conversation.inboxId"
                            :start-wait="startWait"
                            :addressee-name="selected?.name ?? 'the chat'"
                            @retry-delivery="retryDelivery"
                            @reply="(target) => (replyingTo = target)"
                            @older="timeline.loadOlder"
                            @check-again="(intent) => owner?.retry(intent, protectedProp)"
                            @restore="(intentKey) => owner?.restore(intentKey)"
                            @discard="(intentKey) => owner?.discardRecovery(intentKey)"
                            @open-record="openRecord"
                            @open-log="(lineId) => (agentLogAt = { lineId })"
                        />
                        <template v-if="retryRefusal">
                            <p class="text-small text-danger" role="alert">{{ retryRefusal }}</p>
                        </template>
                        <template v-if="openedRecord !== null">
                            <RecordPanel :card="openedRecord" @close="closeRecord" />
                        </template>
                        <p role="status" aria-live="polite" class="sr-only">
                            {{ owner?.announcement.value }} {{ arrival }}
                        </p>
                        <template v-if="selected">
                            <AgentRow
                                :agent="selected"
                                :is-menu-only="isEmptyChat"
                                :inbox-id="conversation.inboxId"
                                :seed="conversation.runningCommand"
                                @switch-driver="openSwitch"
                                @session-ended="focusComposer"
                            />
                        </template>
                        <DockStack
                            :key="conversation.inboxId"
                            :dock="conversation.dock"
                            :inbox-id="conversation.inboxId"
                            :load-more="loadMore"
                        />
                        <template v-if="selected">
                            <VerifyingSessionCard :agent="selected" />
                        </template>
                    </div>
                </Transition>
                <!-- While the start's steps play they stand alone; the composer comes once the start is done. -->
                <Composer
                    v-if="!startsChat"
                    ref="composerView"
                    :class="{ 'mb-auto': isEmptyChat }"
                    :draft-key="key"
                    :agent="agentIdsInChat.length === 1 ? (selected?.id ?? null) : null"
                    :addressee-name="selected?.name ?? null"
                    :session-id="conversation.sessionId"
                    :inbox-id="conversation.inboxId"
                    :replying-to="replyingTo"
                    :conversation-prop="protectedProp"
                    :working-agent="workingAgent"
                    @replied="replyingTo = null"
                    @cancel-reply="replyingTo = null"
                />
                <template v-if="agentLogAt !== null && selected">
                    <AgentLogPanel
                        :key="selected.id"
                        :agent-id="selected.id"
                        :agent-name="selected.name"
                        :opened-at="agentLogAt.lineId"
                        @close="agentLogAt = null"
                    />
                </template>
                <template v-if="liveStage === 'refused'">
                    <p role="status" class="flex items-center gap-2 text-small text-text-3">
                        Disconnected. The messages, your place and your draft are kept.
                        <Button size="small" variant="bordered" @click="retryLiveConnection()">Reconnect</Button>
                    </p>
                </template>
            </template>
            <template v-else>
                <p class="m-auto text-empty text-text-3" role="status">Loading the conversation…</p>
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
