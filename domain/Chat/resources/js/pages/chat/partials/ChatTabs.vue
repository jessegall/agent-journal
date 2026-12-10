<script setup lang="ts">
import { useChatReload } from "../../../composables/useChatReload";
import TabCount from "@components/tabs/TabCount.vue";
import Button from "@components/button/Button.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Tab from "@components/tabs/Tab.vue";
import Tabs from "@components/tabs/Tabs.vue";
import Icon from "@components/icon/Icon.vue";
import IconButton from "@components/button/IconButton.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSkeleton from "@components/menu/MenuSkeleton.vue";
import RenameDialog from "@components/dialog/RenameDialog.vue";
import Toast from "@components/feedback/Toast.vue";
import { useAppContext } from "@shared/appContext";
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { agentStateOf, driverOf } from "../../../sessionStyles";
import { useOpenChats } from "../../../composables/useOpenChats";
import ConversationMenu from "./ConversationMenu.vue";
import { onChatChoiceRequest, onNewChatRequest } from "../../../composables/useChatBarRequests";
import { chooseChat } from "../../../chatChoice";
import { router, useProp } from "@inertiajs/vue3";
import { newChat, rename } from "@generated/routes/chat";

/**
 * The open chats in Home's one chat bar, so the user moves between several agents: each tab shows the agent, its state
 * and unread count, and closing one leaves the agent working. Find opens the chat list, which finds any chat.
 */
const props = defineProps<{
    agents: AgentOptionData[];
    selectedAgentId: string | undefined;
    // The chats that have a column side by side, which their tabs underline.
}>();

const reload = useChatReload();
const { viewer } = useAppContext();
const viewerId = viewer.value.id ?? "guest";
const renaming = ref(false);
const openChats = useOpenChats(viewerId);

const { value: openSummaries } = useProp<AgentOptionData[]>("chatTabAgents");
const tabAgents = computed(() => [...props.agents, ...(openSummaries.value ?? [])]);
const tabs = computed(() => openChats.chats.agentIds.flatMap((id) => {
    const agent = tabAgents.value.find((item) => item.id === id && !item.isRetired);
    return agent === undefined ? [] : [agent];
}));

const selectedChat = computed(() => {
    const agent = tabAgents.value.find(item => item.id === props.selectedAgentId);
    return agent?.inboxId ? { id: agent.inboxId, name: agent.chatName ?? agent.name } : null;
});

function readTabs(): void {
    reload({
        only: ["chatTabAgents"],
        data: { tabAgents: openChats.chats.agentIds.slice(0, 20) },


    });
}

const openAndListedIds = computed(() => [
    ...openChats.chats.agentIds,
    ...props.agents.map((agent) => agent.id),
].join(","));

let isTabReadPlanned = false;

// The chat opening its own tab right after the bar mounts is one change with the mount, so the two share one read.
function planTabRead(): void {
    if (isTabReadPlanned) {
        return;
    }

    isTabReadPlanned = true;
    void nextTick(() => {
        isTabReadPlanned = false;
        readTabs();
    });
}

watch(openAndListedIds, planTabRead, { immediate: true });
const otherFolded = ref<AgentOptionData[]>([]);
const foldedMissing = computed(() =>
    openChats.chats.foldedAgentIds.filter((id) => !props.agents.some((agent) => agent.id === id)),
);
const folded = computed(() =>
    openChats.chats.foldedAgentIds.flatMap((id) => {
        const agent =
            props.agents.find((entry) => entry.id === id) ?? otherFolded.value.find((entry) => entry.id === id);

        return agent && !agent.isRetired && agent.sessionId !== null ? [agent] : [];
    }),
);
const isReadingFolded = ref(false);
const foldedReadFailed = ref(false);
const FOLDED_BATCH_SIZE = 20;

/**
 * One batch of folded chats, each agent under its own key; an agent with no running chat the viewer may see is left out.
 */
function readFoldedBatch(agentIds: string[]): Promise<AgentOptionData[]> {
    const keys = agentIds.map((agentId) => `foldedChat_${agentId}`);

    return new Promise((resolve, refuse) => {
        const failed = (): false => {
            refuse(new Error("The folded chats could not be read."));

            return false;
        };

        router.reload({
            only: keys,
            data: { foldedChats: agentIds },
            async: true,
            preserveUrl: true,
            preserveErrors: true,
            onSuccess: (page) => {
                const read = keys.map((key) => page.props[key] as AgentOptionData | null | undefined);
                resolve(read.filter((agent): agent is AgentOptionData => !!agent));
            },
            onHttpException: failed,
            onNetworkError: failed,
            onFinish: () => refuse(new Error("The folded chats read ended without a reply.")),
        });
    });
}

async function readFolded(): Promise<void> {
    const ids = foldedMissing.value;

    if (ids.length === 0 || isReadingFolded.value) {
        return;
    }

    isReadingFolded.value = true;
    foldedReadFailed.value = false;
    otherFolded.value = [];

    try {
        for (let start = 0; start < ids.length; start += FOLDED_BATCH_SIZE) {
            const batch = await readFoldedBatch(ids.slice(start, start + FOLDED_BATCH_SIZE));
            otherFolded.value = [...otherFolded.value, ...batch];
        }
    } catch {
        foldedReadFailed.value = true;
    } finally {
        isReadingFolded.value = false;
    }
}

// The chat shown is always open as a tab, and the most recently used.
watch(
    () => props.selectedAgentId,
    (agentId) => {
        if (agentId !== undefined) {
            openChats.open(agentId);
        }
    },
    { immediate: true },
);

function tabId(agent: AgentOptionData): string {
    return `chat-tab-${agent.id}`;
}

// Choosing a chat opens that agent's chat page; an agent the page does not list yet is opened by its id alone.
function chooseById(agentId: string): void {
    chooseChat(props.agents.find((agent) => agent.id === agentId) ?? { id: agentId, inboxId: null });
}

function choose(agent: AgentOptionData): void {
    chooseChat(agent);
}

function reopen(agent: AgentOptionData): void {
    openChats.open(agent.id);
    choose(agent);
    void nextTick(() => document.getElementById(tabId(agent))?.focus());
}

onChatChoiceRequest(chooseById);

async function close(agent: AgentOptionData): Promise<void> {
    const position = tabs.value.indexOf(agent);
    openChats.close(agent.id, agent.chatName ?? agent.name);
    const neighbour = tabs.value[Math.min(position, tabs.value.length - 1)];

    if (agent.id === props.selectedAgentId) {
        if (neighbour === undefined) {
            openNewChat();
        } else {
            choose(neighbour);
        }
    }

    await nextTick();
    document.getElementById(neighbour === undefined ? "new-chat-tab" : tabId(neighbour))?.focus();
}

function closeTab(id: string): void {
    const agent = tabs.value.find((each) => each.id === id);

    if (agent !== undefined) void close(agent);
}

function chooseTab(id: string): void {
    const agent = tabs.value.find((each) => each.id === id);

    if (agent !== undefined) {
        choose(agent);
    }
}

// New chat is a page of its own, reached from the tab, the chat list and Option+N.
function openNewChat(): void {
    router.visit(newChat());
}

onNewChatRequest(openNewChat);

function openOnShortcut(event: KeyboardEvent): void {
    if (event.altKey && !event.metaKey && !event.ctrlKey && event.code === "KeyN") {
        event.preventDefault();
        openNewChat();
    }
}

onMounted(() => window.addEventListener("keydown", openOnShortcut));
onBeforeUnmount(() => window.removeEventListener("keydown", openOnShortcut));

</script>

<template>
    <div class="@container/bar flex h-full w-full min-w-0 items-stretch gap-1" data-chat-tabs>
        <Tabs
            variant="bare"
            label="Open chats"
            :model-value="selectedAgentId ?? ''"
            class="min-w-0 overflow-x-auto [scrollbar-width:none]"
            @update:model-value="chooseTab"
            @close="closeTab"
        >
            <template #tabs>
                <template v-for="agent in tabs" :key="agent.id">
                    <Tab
                        bare
                        strip
                        closable
                        :value="agent.id"
                        :label="agent.chatName ?? agent.name"
                        :id="tabId(agent)"
                        :data-chat-tab="agent.id"
                        class="flex min-w-0 items-center gap-1.5 whitespace-nowrap"
                    >
                        <DriverMark :driver="driverOf(agent) ?? ''" :size="12" :state="agentStateOf(agent)" />
                        <span class="min-w-0 truncate">{{ agent.chatName ?? agent.name }}</span>
                        <template v-if="agent.unreadCount > 0">
                            <TabCount :count="agent.unreadCount" :aria-label="`${agent.unreadCount} unread`" />
                        </template>
                        <template #close="{ close: closeCurrent }">
                            <IconButton
                                icon="close"
                                size="xs"
                                :tooltip="false"
                                :label="`Close the tab of ${agent.chatName ?? agent.name}`"
                                class="opacity-0 group-hover/tab:opacity-100 focus-visible:opacity-100"
                                :data-close-tab="agent.id"
                                @click="closeCurrent()"
                            />
                        </template>
                    </Tab>
                </template>
            </template>
        </Tabs>
        <Button
            variant="bare"
            class="flex flex-none items-center gap-1.5 px-2.5 text-small whitespace-nowrap text-text-2 hover:bg-hover"
            :href="newChat()"
            title="New chat · ⌥N"
            id="new-chat-tab"
            data-new-chat-tab
        >
            <Icon name="plus" :size="14" />
            <span class="@max-[820px]/bar:hidden">New chat</span>
        </Button>
        <span class="flex-1"></span>
        <span class="flex flex-none items-center gap-0.5 pr-1">
            <template v-if="folded.length > 0 || foldedMissing.length > 0">
                <Menu
                    label="Folded chats"
                    align="right"
                    keeps-open-without-items
                    class="flex flex-none items-center"
                    @opened="readFolded"
                >
                    <template #trigger><Icon name="tab" :size="14" /></template>
                    <template v-for="agent in folded" :key="agent.id">
                        <MenuItem :data-folded-chat="agent.id" @click="reopen(agent)">
                            <template #leading>
                                <DriverMark :driver="driverOf(agent) ?? ''" :size="12" :state="agentStateOf(agent)" />
                            </template>
                            {{ agent.chatName ?? agent.name }}
                        </MenuItem>
                    </template>
                    <template v-if="isReadingFolded">
                        <MenuSkeleton label="Loading folded chats" />
                    </template>
                    <template v-else-if="foldedReadFailed">
                        <p role="status" class="px-2 py-1 text-small text-text-3">Could not load folded chats.</p>
                    </template>
                    <template v-else-if="folded.length === 0">
                        <p role="status" class="px-2 py-1 text-small text-text-3">No active folded chats.</p>
                    </template>
                </Menu>
            </template>
            <IconButton v-if="selectedChat && viewer.type === 'owner'" icon="pencil" label="Rename chat"
                @click="renaming = true" />
            <ConversationMenu
                :agents="tabs"
                :selected-agent-id="selectedAgentId"
                :open-agent-ids="openChats.chats.agentIds"
                @new-chat="openNewChat"
            />
        </span>
        <RenameDialog v-if="renaming && selectedChat" :open="true" title="Rename chat" :name="selectedChat.name"
            :url="rename.url(selectedChat.id)" :maximum="120" @close="renaming = false" />
        <!-- The bar is a size container, which would hold the toast above the page; it shows over the page instead. -->
        <Teleport to="body">
            <template v-if="openChats.closed.value">
                <Toast
                    :text="`Closed the tab of ${openChats.closed.value.name}; it keeps working.`"
                    undo
                    @undo="openChats.restore()"
                    @close="openChats.forgetClosed()"
                />
            </template>
        </Teleport>
    </div>
</template>
