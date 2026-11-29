<script setup lang="ts">
import Button from "@library/Button";
import RowSkeleton from "@library/RowSkeleton";
import { useAppContext } from "@library/appContext";
import { useHostProp } from "@library/hostProp";
import { useIsInWindow, useWindowReload } from "@library/useWindowQuery";
import type { ChatData } from "@generated/types/chat";
import { computed, nextTick, reactive, ref, watch } from "vue";
import { requestChatChoice } from "../../composables/useChatBarAsks";
import { useOpenChats } from "../../composables/useOpenChats";
import { useReadConversations } from "../../composables/useReadConversations";
import ChatPane from "./partials/ChatPane.vue";
import TerminalModal from "./partials/TerminalModal.vue";

const props = defineProps<ChatData>();
// A new object per answer, as the page's data prop was, so every read reaches the watches below.
const data = computed(() => ({ ...props }));
const { viewer } = useAppContext();
const inWindow = useIsInWindow();
const hostProp = useHostProp();
const reload = useWindowReload();
const openChats = useOpenChats(viewer.value.id ?? "guest");
const conversations = useReadConversations(() => viewer.value.id);
const reading = ref<string | null>(null);
const failed = reactive(new Set<string>());

watch(
  () => data.value.conversation,
  (conversation) => {
    if (conversation !== undefined) {
      conversations.remember(conversation, data.value.agents);
    }
  },
  { immediate: true },
);

const agents = computed(() => {
  const chosen = data.value.selectedAgentId;

  if (!inWindow || chosen === undefined || openChats.chats.columns < 2) {
    return [];
  }

  return [chosen, ...openChats.besideOf(chosen)];
});
const columns = computed(() => agents.value.map((agentId) => ({ agentId, chat: columnOf(agentId) })));
const chosenChat = computed(() => columnOf(data.value.selectedAgentId) ?? data.value);
const unread = computed(() => agents.value.find((id) => conversations.forAgent(id) === undefined && !failed.has(id)));

watch([unread, reading], ([agentId, pending]) => {
  if (agentId !== undefined && pending === null) {
    readColumn(agentId);
  }
}, { immediate: true });
watch(agents, (visible) => {
  for (const agent of failed) {
    if (!visible.includes(agent)) {
      failed.delete(agent);
    }
  }
});

function columnOf(agentId: string | undefined): ChatData | undefined {
  if (!inWindow || agentId === undefined) {
    return undefined;
  }

  const remembered = conversations.forAgent(agentId);

  if (remembered === undefined) {
    return undefined;
  }

  return {
    ...data.value,
    selectedAgentId: agentId,
    conversation: remembered.conversation,
    agents: remembered.agent !== undefined && !data.value.agents.some((agent) => agent.id === agentId)
      ? [...data.value.agents, remembered.agent]
      : data.value.agents,
    dockSections: agentId === data.value.selectedAgentId ? data.value.dockSections : [],
  };
}

function readColumn(agentId: string): void {
  if (reading.value !== null) {
    return;
  }

  failed.delete(agentId);
  reading.value = agentId;
  reload({ read: agentId, dock: undefined }, {
    preserveUrl: true,
    onNetworkError: () => true,
    onHttpException: () => true,
    onFinish: () => void nextTick(() => {
      if (conversations.forAgent(agentId) === undefined) {
        failed.add(agentId);
      }

      reading.value = null;
    }),
  });
}

function chooseColumn(agentId: string): void {
  const agent = data.value.agents.find((candidate) => candidate.id === agentId);

  if (agent !== undefined && agentId !== data.value.selectedAgentId) {
    requestChatChoice(agent.id, agent.sessionId);
  }
}

function loadMore(token: string): void {
  reload({ dock: token });
}

function loadMoreIn(agentId: string, token: string): void {
  reload({ read: agentId, dock: token }, { preserveUrl: true });
}
</script>

<template>
  <template v-if="columns.length > 1">
    <div
      class="grid h-full min-h-0 w-full grid-flow-col auto-cols-[minmax(400px,1fr)] gap-2 overflow-x-auto"
      data-side-by-side
    >
      <template v-for="column in columns" :key="column.agentId">
        <div
          class="min-h-0 rounded-card border border-line"
          :data-column="column.agentId"
          @focusin="chooseColumn(column.agentId)"
        >
          <template v-if="column.chat">
            <ChatPane
              :chat="column.chat"
              :offers-choice="false"
              :load-more="(token) => loadMoreIn(column.agentId, token)"
              :protected-prop="hostProp"
            />
          </template>
          <template v-else>
            <div class="p-4" data-column-loading>
              <template v-if="failed.has(column.agentId)">
                <Button variant="bordered" @click="readColumn(column.agentId)">Retry conversation</Button>
              </template>
              <template v-else>
                <RowSkeleton label="Loading this chat" />
              </template>
            </div>
          </template>
        </div>
      </template>
    </div>
  </template>
  <template v-else>
    <ChatPane
      :chat="chosenChat"
      :offers-choice="!inWindow"
      :load-more="loadMore"
      :protected-prop="hostProp"
    />
  </template>
  <TerminalModal :agents="data.agents" />
</template>
