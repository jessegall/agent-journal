<script setup lang="ts">
import { InfiniteScroll } from "@inertiajs/vue3";
import MenuFooter from "@components/menu/MenuFooter.vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import KeyboardKey from "@components/Text/KeyboardKey.vue";
import Icon from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import ChipButton from "@components/button/ChipButton.vue";
import Popover from "@components/menu/Popover.vue";
import SearchField from "@components/form/SearchField.vue";
import { useHostKey } from "@shared/hostKey";
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { CHAT_LIST_FILTERS, chatListItems, type ChatListFilter } from "../../../chatList";
import ConversationItem from "./ConversationItem.vue";
import { requestChatChoice } from "../../../composables/useChatBarRequests";
import { useAgentChoices } from "../../../composables/useAgentChoices";
import { chooseChat } from "../../../chatChoice";
import { carriesRecord, droppedRecord, handOverText, useHandOver } from "../../../composables/useHandOver";

/**
 * The one chat list, opened from Find in the chat bar or Option+F, so the user finds and opens any agent's chat: a
 * search, filters, the chats on Home then the recent ones, retired agents behind a toggle, and New chat at its bottom.
 * A dropped record is handed to that agent.
 */
const props = defineProps<{
    agents: AgentOptionData[];
    selectedAgentId: string | undefined;
    openAgentIds: string[];
}>();

const emit = defineEmits<{
    newChat: [];
}>();

const LIST_ID = "chat-list-rows";

const trigger = useTemplateRef<InstanceType<typeof IconButton>>("trigger");
const anchor = computed<HTMLElement | null>(() => trigger.value?.$el ?? null);
const isOpen = ref(false);
const search = ref("");
const filter = ref<ChatListFilter>("all");
const showsRetired = ref(false);
const activeIndex = ref(0);

const choices = useAgentChoices(isOpen, computed(() => ({
    search: search.value.trim().slice(0, 200),
    filter: filter.value,
    showsRetired: showsRetired.value,
})));
const ranked = computed(() => {
    const ids = new Set(choices.agents.value.map((agent) => agent.id));
    return [...props.agents.filter((agent) => !ids.has(agent.id)), ...choices.agents.value];
});
const retiredCount = computed(() => ranked.value.filter((agent) => agent.isRetired).length);
const waitingCount = computed(() => ranked.value.filter((agent) => agent.waitsOnYou && !agent.isRetired).length);
const matching = computed(() => chatListItems(ranked.value, filter.value, search.value));

const hiddenRetired = computed(() =>
    showsRetired.value ? 0 : matching.value.filter((agent) => agent.isRetired).length,
);
const working = computed(() => matching.value.filter((agent) => !agent.isRetired));
// The groups in the order they show, each with its rows; an empty group is left out.
const groups = computed(() =>
    [
        {
            label: "On Home",
            hint: "the tabs",
            rows: working.value.filter((agent) => props.openAgentIds.includes(agent.id)),
        },
        {
            label: "Recent",
            hint: "most recent first",
            rows: working.value.filter((agent) => !props.openAgentIds.includes(agent.id)),
        },
        {
            label: "Retired",
            hint: "read only",
            rows: showsRetired.value ? matching.value.filter((agent) => agent.isRetired) : [],
        },
    ].filter((group) => group.rows.length > 0),
);
const shownItems = computed(() => groups.value.flatMap((group) => group.rows));
const activeAgent = computed(() => shownItems.value[activeIndex.value]);
const activeItemId = computed({
    get: () => (activeAgent.value === undefined ? null : itemId(activeAgent.value)),
    set: (id: string | null) => {
        const index = shownItems.value.findIndex((agent) => itemId(agent) === id);

        if (index >= 0) {
            activeIndex.value = index;
        }
    },
});

watch([search, filter, showsRetired], () => (activeIndex.value = 0));
// Each opening of the list starts on its first row, never where the last one was left.
watch(isOpen, (open) => {
    if (open) activeIndex.value = 0;
});

watch(shownItems, (items, previous) => {
    const active = previous[activeIndex.value]?.id;
    const retained = items.findIndex((agent) => agent.id === active);
    activeIndex.value = retained >= 0 ? retained : Math.max(0, Math.min(activeIndex.value, items.length - 1));
});

function itemId(agent: AgentOptionData): string {
    return `chat-list-row-${agent.id}`;
}

function toggle(): void {
    isOpen.value = !isOpen.value;
}

function move(step: 1 | -1): void {
    const last = shownItems.value.length - 1;
    activeIndex.value = Math.max(0, Math.min(last, activeIndex.value + step));
}

// On Home the chat bar chooses the chat, reading its tabs and the chat window again; on its own page the page does.
const hostKey = useHostKey();

function choose(agent: AgentOptionData): void {
    isOpen.value = false;

    if (hostKey === "page") {
        chooseChat(agent);

        return;
    }

    requestChatChoice(agent.id, agent.sessionId);
}

function newChat(): void {
    isOpen.value = false;
    emit("newChat");
}

function openActive(): void {
    if (activeAgent.value !== undefined) {
        choose(activeAgent.value);
    }
}

// Option+F opens the list wherever it is offered, with a chat open or none.
function openOnShortcut(event: KeyboardEvent): void {
    if (event.altKey && !event.metaKey && !event.ctrlKey && event.code === "KeyF") {
        event.preventDefault();
        isOpen.value = true;
    }
}

onMounted(() => window.addEventListener("keydown", openOnShortcut));
onBeforeUnmount(() => window.removeEventListener("keydown", openOnShortcut));

function openOnDrag(event: DragEvent): void {
    if (carriesRecord(event)) {
        isOpen.value = true;
    }
}

const handOver = useHandOver();

function handTo(event: DragEvent, agent: AgentOptionData): void {
    handOver.hold({ agentId: agent.id, text: handOverText(droppedRecord(event)) });
    choose(agent);
}
</script>

<template>
    <div class="relative" @dragenter="openOnDrag" @dragover="carriesRecord($event) && $event.preventDefault()">
        <IconButton
            ref="trigger"
            icon="search"
            label="Find a chat or an agent · ⌥F"
            :tooltip="false"
            haspopup="dialog"
            :expanded="isOpen"
            data-chat-list-trigger
            @click="toggle"
        />
        <Popover v-model:open="isOpen" label="Chats" :anchor="anchor" :width="384" side="below" align="right">
            <div>
                <SearchField
                    v-model="search"
                    label="Find a chat"
                    placeholder="Find a chat or an agent"
                    :controls="LIST_ID"
                    :active-descendant="activeAgent ? itemId(activeAgent) : undefined"
                    @move="move"
                    @run="openActive"
                    @close="isOpen = false"
                />
            </div>
            <div class="flex flex-wrap gap-1 px-3 py-2" role="group" aria-label="Show">
                <template v-for="choice in CHAT_LIST_FILTERS" :key="choice.value">
                    <ChipButton
                        shape="pill"
                        :pressed="filter === choice.value"
                        :count="choice.value === 'waiting' && waitingCount > 0 ? waitingCount : undefined"
                        :data-filter="choice.value"
                        @click="filter = choice.value"
                        >{{ choice.label }}</ChipButton
                    >
                </template>
            </div>
            <ListBox
                :id="LIST_ID"
                size="bare"
                label="Chats"
                v-model:active-id="activeItemId"
                class="max-h-[336px] overflow-y-auto pb-1"
                data-chat-list
            >
                <template v-for="group in groups" :key="group.label">
                    <div
                        role="presentation"
                        class="flex items-baseline gap-2 px-3 pt-2 pb-1 text-badge text-text-3"
                        :data-group="group.label"
                    >
                        <span class="font-medium text-text-2">{{ group.label }}</span>
                        <span>{{ group.hint }}</span>
                    </div>
                    <template v-for="agent in group.rows" :key="agent.id">
                        <ConversationItem
                            :agent="agent"
                            :row-id="itemId(agent)"
                            :search="search"
                            :is-active="agent.id === activeAgent?.id"
                            :is-chosen="agent.id === selectedAgentId"
                            @choose="choose(agent)"
                            @drop="handTo($event, agent)"
                        />
                    </template>
                </template>
                <template v-if="shownItems.length === 0">
                    <div class="flex flex-col items-start gap-1.5 px-3 py-3" role="status" data-no-match>
                        <template v-if="search.trim() !== ''">
                            <b class="text-body text-text">No chat matches “{{ search.trim() }}”</b>
                        </template>
                        <template v-else-if="filter === 'waiting'">
                            <b class="text-body text-text">Nothing waits on you</b>
                            <span class="text-small text-text-3"
                                >When an agent asks you something, its chat shows here.</span
                            >
                        </template>
                        <template v-else>
                            <b class="text-body text-text">No chats here yet</b>
                        </template>
                        <span class="flex gap-1.5">
                            <template v-if="hiddenRetired > 0">
                                <Button size="small" variant="bordered" @click="showsRetired = true"
                                    >Show retired agents</Button
                                >
                            </template>
                            <Button size="small" variant="bordered" @click="newChat">New chat</Button>
                        </span>
                    </div>
                </template>
                <template v-if="retiredCount > 0 && (shownItems.length > 0 || showsRetired)">
                    <Button
                        variant="bare"
                        type="button"
                        class="w-full px-3 py-1.5 text-left text-small text-text-3 hover:bg-hover"
                        data-retired-toggle
                        @click="showsRetired = !showsRetired"
                    >
                        {{ showsRetired ? "Hide retired agents" : `Show ${retiredCount} retired agents` }}
                    </Button>
                </template>
                <InfiniteScroll
                    v-if="choices.ready.value"
                    :key="choices.requestId.value"
                    data="agentChoices"
                    :params="choices.parameters.value"
                    :buffer="48"
                    only-next
                    preserve-url
                >
                    <template #next="{ fetch, hasMore, loading }">
                        <Button v-if="hasMore" variant="bare" :disabled="loading" data-more-chats @click="fetch">
                            {{ loading ? "Reading more chats…" : "Show more chats" }}
                        </Button>
                    </template>
                </InfiniteScroll>
                <Button v-if="choices.failed.value" variant="bare" @click="choices.refresh">Retry chats</Button>
            </ListBox>
            <MenuFooter class="px-3 py-2">
                <Button
                    variant="bare"
                    type="button"
                    class="flex w-full items-center gap-2 rounded-field px-1.5 py-1 text-left text-body text-text hover:bg-hover"
                    data-new-chat
                    @click="newChat"
                >
                    <Icon name="plus" :size="14" />
                    <span class="flex flex-1 flex-col leading-[1.25]"
                        >New chat<small class="text-badge text-text-3">Starts another main agent</small></span
                    >
                    <KeyboardKey>⌥N</KeyboardKey>
                </Button>
            </MenuFooter>
        </Popover>
    </div>
</template>
