<script setup lang="ts">
import Button from "@library/Button";
import DriverMark from "@library/DriverMark";
import Tab from "@library/Tab";
import Tabs from "@library/Tabs";
import Icon from "@library/Icon";
import IconButton from "@library/IconButton";
import Toast from "@library/Toast";
import { useAppContext } from "@library/appContext";
import { useHostProp } from "@library/hostProp";
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import type { AgentOptionData, AgentPageCursorData } from "@generated/types/chat";
import { agentStateOf } from "../../../sessionLooks";
import { useOpenChats } from "../../../composables/useOpenChats";
import ChatLayoutPicker from "./ChatLayoutPicker.vue";
import ConversationMenu from "./ConversationMenu.vue";
import { onChatChoiceRequest, onNewChatRequest } from "../../../composables/useChatBarAsks";
import { chooseHomeChat } from "../../../chatChoice";
import NewChatDialog from "./NewChatDialog.vue";

/**
 * The open chats in Home's one chat bar, so the user moves between several agents: each tab shows the agent, its state
 * and unread count, and closing one leaves the agent working. Find opens the chat list, which finds any chat.
 */
const props = defineProps<{
  agents: AgentOptionData[];
  // Where the chat list's next page starts; none when the agents given are all there are.
  nextAgents: AgentPageCursorData | null;
  selectedAgentId: string | undefined;
  // The chats that have a column side by side, which their tabs underline.
  columnAgentIds: string[];
}>();

const { viewer } = useAppContext();
const viewerId = viewer.value.id ?? "guest";
const openChats = useOpenChats(viewerId);
const closed = ref<{ agent: AgentOptionData; place: number } | null>(null);

const tabs = computed(() =>
  openChats.chats.agentIds.flatMap((id) =>
    props.agents.filter((agent) => agent.id === id && !agent.isRetired),
  ),
);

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

// Choosing a chat reads only the chat window and this bar again, and only the chosen chat's conversation.
const barProp = useHostProp();

function chooseById(agentId: string, sessionId: string | null): void {
  chooseHomeChat(barProp, agentId, sessionId);
}

function choose(agent: AgentOptionData): void {
  chooseById(agent.id, agent.sessionId);
}

onChatChoiceRequest(chooseById);

function close(agent: AgentOptionData): void {
  const place = tabs.value.indexOf(agent);
  openChats.close(agent.id);
  closed.value = { agent, place };
  const neighbour = tabs.value[Math.min(place, tabs.value.length - 1)];

  if (agent.id === props.selectedAgentId && neighbour !== undefined) {
    choose(neighbour);
  }
}

function undoClose(): void {
  const undone = closed.value;

  if (undone !== null) {
    openChats.restore(undone.agent.id, undone.place);
    closed.value = null;
  }
}

function chooseTab(id: string): void {
  const agent = tabs.value.find((each) => each.id === id);

  if (agent !== undefined) {
    choose(agent);
  }
}

// Opening a chat beside the chosen one opens its tab and shows the open chats side by side.
function openBeside(other: AgentOptionData): void {
  openChats.open(other.id);

  if (props.selectedAgentId !== undefined) {
    openChats.open(props.selectedAgentId);
  }

  openChats.showColumns(Math.max(2, openChats.chats.columns));
}

function opened(agentId: string): void {
  openChats.open(agentId);
  chooseById(agentId, null);
}

// New chat opens the dialog that chooses what the chat starts on; nothing is made until it starts.
const isNewChatOpen = ref(false);
const nextAgentName = computed(() => `Agent ${props.agents.length + 1}`);

function openNewChat(): void {
  isNewChatOpen.value = true;
}

function startedNewChat(agentId: string): void {
  isNewChatOpen.value = false;
  opened(agentId);
}

onNewChatRequest(openNewChat);

function openOnShortcut(event: KeyboardEvent): void {
  if (
    event.altKey &&
    !event.metaKey &&
    !event.ctrlKey &&
    event.code === "KeyN"
  ) {
    event.preventDefault();
    openNewChat();
  }
}

onMounted(() => {
  window.addEventListener("keydown", openOnShortcut);
  openNewChatAsked();
});

// Back to New chat on Accounts comes to Home with newChat=1: it opens New chat once and leaves the address clean.
function openNewChatAsked(): void {
  const address = new URL(window.location.href);

  if (address.searchParams.get("newChat") !== "1") {
    return;
  }

  address.searchParams.delete("newChat");
  window.history.replaceState(window.history.state, "", `${address.pathname}${address.search}${address.hash}`);
  openNewChat();
}
onBeforeUnmount(() => window.removeEventListener("keydown", openOnShortcut));
</script>

<template>
  <div
    class="@container/bar flex h-full w-full min-w-0 items-stretch gap-1"
    data-chat-tabs
  >
    <Tabs
      variant="bare"
      label="Open chats"
      :model-value="selectedAgentId ?? ''"
      class="min-w-0 overflow-x-auto [scrollbar-width:none]"
      @update:model-value="chooseTab"
    >
      <template #tabs>
        <template v-for="agent in tabs" :key="agent.id">
          <div
            class="group/tab flex max-w-[220px] flex-none items-center gap-1.5 border-r border-line px-2.5 text-small"
            :class="
              agent.id === selectedAgentId
                ? 'bg-bg text-text'
                : 'text-text-2 hover:bg-hover'
            "
          >
            <Tab
              bare
              :value="agent.id"
              :label="agent.name"
              :id="tabId(agent)"
              :data-chat-tab="agent.id"
              class="flex min-w-0 items-center gap-1.5 whitespace-nowrap"
              :class="
                columnAgentIds.includes(agent.id) &&
                'underline underline-offset-4'
              "
              @keydown.delete.prevent="close(agent)"
            >
              <DriverMark
                :driver="agent.sessionDriver ?? ''"
                :size="12"
                :state="agentStateOf(agent)"
              />
              <span class="min-w-0 truncate">{{
                agent.isMain ? `${agent.name} · main` : agent.name
              }}</span>
              <template v-if="agent.unreadCount > 0">
                <span
                  class="font-medium text-text"
                  :aria-label="`${agent.unreadCount} unread`"
                  >{{ agent.unreadCount }}</span
                >
              </template>
            </Tab>
            <IconButton
              icon="close"
              size="xs"
              :tooltip="false"
              :label="`Close the tab of ${agent.name}`"
              class="opacity-0 group-hover/tab:opacity-100 focus-visible:opacity-100"
              :data-close-tab="agent.id"
              @click="close(agent)"
            />
          </div>
        </template>
      </template>
    </Tabs>
    <Button
      variant="bare"
      class="flex flex-none items-center gap-1.5 px-2.5 text-small whitespace-nowrap text-text-2 hover:bg-hover"
      aria-haspopup="dialog"
      :aria-expanded="isNewChatOpen"
      title="New chat · ⌥N"
      data-new-chat-tab
      @click="openNewChat"
    >
      <Icon name="plus" :size="14" />
      <span class="@max-[820px]/bar:hidden">New chat</span>
    </Button>
    <span class="flex-1"></span>
    <span class="flex flex-none items-center gap-0.5 pr-1">
      <ConversationMenu
        :agents="agents"
        :next-agents="nextAgents"
        :selected-agent-id="selectedAgentId"
        :open-agent-ids="openChats.chats.agentIds"
        @new-chat="openNewChat"
        @open-beside="openBeside"
      />
      <ChatLayoutPicker />
    </span>
    <NewChatDialog
      v-if="isNewChatOpen"
      :open="isNewChatOpen"
      :agent-name="nextAgentName"
      @close="isNewChatOpen = false"
      @started="startedNewChat"
    />
    <template v-if="closed">
      <Toast
        :text="`Closed the tab of ${closed.agent.name}; it keeps working.`"
        undo
        @undo="undoClose"
        @close="closed = null"
      />
    </template>
  </div>
</template>
