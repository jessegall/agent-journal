<script setup lang="ts">
import Button from "@kit/Button";
import Dialog from "@kit/Dialog";
import Icon from "@kit/Icon";
import Input from "@kit/Input";
import Textarea from "@kit/Textarea";
import { useAppContext } from "@kit/appContext";
import { keyedPost } from "@kit/keyedPost";
import { newRequestId } from "@kit/requestId";
import { accountsPage, createMainAgent } from "@kit/sessionStarts";
import { computed, ref } from "vue";
import { useStartDriverChoice } from "../../../composables/useStartDriverChoice";
import { keepNewChatChoice, readNewChatChoice } from "../../../newChatChoice";
import StartChoiceFields from "./StartChoiceFields.vue";
import StartLocationFields from "./StartLocationFields.vue";
import type { ProjectLocationData } from "@generated/types/core";

/**
 * New chat: a new main agent, chosen before anything is made, on a signed-in driver, its account when there are
 * several, the model and the effort (the last new chat's choice preselected), the project it works in and how it
 * works in its files, with an optional title and first message. Start makes the chat and starts its agent in one
 * request, so a refused start makes nothing and keeps every choice.
 */
const props = defineProps<{ open: boolean; agentName: string }>();
const emit = defineEmits<{ close: []; started: [agentId: string]; openConnectedProjects: [] }>();

const TITLE_MAXIMUM = 120;

const { viewer } = useAppContext();
const viewerId = viewer.value.id ?? "guest";
const choice = useStartDriverChoice(() => readNewChatChoice(viewerId));
const title = ref("");
const firstMessage = ref("");
const location = ref<ProjectLocationData | null>(null);
const workspaceMode = ref<"direct" | "worktree" | null>(null);
const writesDirectly = ref(false);
const remembered = readNewChatChoice(viewerId);
const rememberedLocation =
  remembered?.sourceType && remembered.sourceId
    ? { sourceType: remembered.sourceType, sourceId: remembered.sourceId, workspaceMode: remembered.workspaceMode ?? null }
    : null;
const isStarting = ref(false);
const refusal = ref<string | null>(null);
let requestId = newRequestId();

const summary = computed(() =>
  [
    choice.chosen.value?.label,
    choice.model.value,
    choice.effort.value && `${choice.effort.value} effort`,
    location.value && `${location.value.label} on ${location.value.machine}`,
    workspaceMode.value === "worktree" ? "its own worktree" : workspaceMode.value === "direct" ? "the files directly" : null,
    location.value && "reads and writes",
  ]
    .filter(Boolean)
    .join(" · "),
);

/**
 * Why Start cannot run yet, the one guard Start, every shortcut and its tooltip read; none when it can.
 */
const notReady = computed<string | null>(() => {
  if (choice.choice() === null) return "Choose a signed-in account, a model and an effort.";
  if (location.value === null) return "Choose the project the agent works in.";
  if (location.value.refusal !== null) return location.value.refusal;
  if (workspaceMode.value === null) return "Choose how the agent works in the project's files.";
  if (workspaceMode.value === "direct" && !writesDirectly.value) return "Confirm the agent may write in these files directly.";

  return null;
});
const startLabel = computed(() => {
  if (isStarting.value) return "Starting…";
  if (refusal.value) return "Start again";

  return firstMessage.value.trim() ? "Start and send" : "Start";
});

function close(): void {
  if (!isStarting.value) {
    emit("close");
  }
}

function refuse(reason: string): void {
  refusal.value = reason;
  requestId = newRequestId();
}

function start(): void {
  const chosen = choice.choice();
  const place = location.value;
  const files = workspaceMode.value;

  if (chosen === null || place === null || files === null || notReady.value !== null || isStarting.value) {
    return;
  }

  const key = requestId;
  isStarting.value = true;
  refusal.value = null;
  keyedPost(
    createMainAgent.url(),
    {
      requestId: key,
      driver: chosen.family,
      model: chosen.model,
      effort: chosen.effort,
      accountId: chosen.accountId,
      accountRevision: chosen.accountRevision,
      title: title.value.trim() || null,
      firstMessage: firstMessage.value.trim() || null,
      sourceType: place.sourceType,
      sourceId: place.sourceId,
      workspaceMode: files,
    },
    key,
    {
      onAccepted: (flash) => {
        keepNewChatChoice(viewerId, {
          ...chosen,
          sourceType: place.sourceType,
          sourceId: place.sourceId,
          workspaceMode: files,
        });

        if (typeof flash.createdAgentId === "string") {
          emit("started", flash.createdAgentId);
        }
      },
      onRefused: (reason) => refuse(`${reason ?? "The chat could not be started"}. Nothing was made.`),
      // The same key and body are kept, so starting again looks the start up by its key before anything new is made.
      onUncertain: () => (refusal.value = "We could not confirm the chat started; Start again finds it if it did."),
      onFinish: () => (isStarting.value = false),
    },
  );
}

function startFromAnywhere(event: KeyboardEvent): void {
  if (event.key === "Enter" && (event.metaKey || event.ctrlKey)) {
    event.preventDefault();
    start();
  }
}
</script>

<template>
  <Dialog
    :open="props.open"
    title="New chat"
    size="lg"
    mobile-sheet
    @close="close"
  >
    <div class="space-y-3" data-new-chat-dialog @keydown="startFromAnywhere">
      <p class="m-0 text-small text-text-3">
        With a new main agent · it becomes {{ agentName }}
      </p>
      <template v-if="choice.startable.value.length === 0">
        <div class="flex items-center gap-2.5" data-no-account>
          <Icon name="users" :size="14" />
          <b class="text-title font-medium text-text"
            >No account is signed in</b
          >
          <span class="flex-1"></span>
          <Button variant="primary" :href="accountsPage.url()" data-add-account
            >Add an account</Button
          >
        </div>
      </template>
      <template v-else>
        <StartChoiceFields
          :choice="choice"
          :disabled="isStarting"
          @submit="start"
        />
      </template>
      <StartLocationFields
        v-model:location="location"
        v-model:mode="workspaceMode"
        v-model:writes-directly="writesDirectly"
        :agent-name="agentName"
        :disabled="isStarting"
        :remembered="rememberedLocation"
        @submit="start"
        @open-connected-projects="emit('openConnectedProjects')"
      />
      <label class="block text-small text-text-3">
        Title (optional)
        <Input
          v-model="title"
          :maxlength="TITLE_MAXIMUM"
          :placeholder="agentName"
          :disabled="isStarting"
          data-new-chat-title
          @keydown.enter.prevent="start"
        />
      </label>
      <label class="block text-small text-text-3">
        First message (optional)
        <Textarea
          v-model="firstMessage"
          :rows="3"
          :disabled="isStarting"
          :placeholder="`What should ${agentName} work on? It is sent as soon as the agent has started.`"
          data-new-chat-message
        />
      </label>
      <p
        v-if="refusal"
        class="m-0 flex items-center gap-1.5 text-small text-danger"
        role="alert"
        data-new-chat-refusal
      >
        <Icon name="alert" :size="14" />{{ refusal }}
      </p>
    </div>
    <template #footer>
      <span
        class="flex-1 text-small text-text-3"
        :role="isStarting ? 'status' : undefined"
        >{{
          isStarting ? "Making the chat and starting its agent…" : summary
        }}</span
      >
      <Button :disabled="isStarting" data-new-chat-cancel @click="close"
        >Cancel</Button
      >
      <Button
        variant="primary"
        :pending="isStarting"
        :disabled="notReady !== null"
        :title="notReady ?? undefined"
        data-new-chat-start
        @click="start"
        >{{ startLabel }}</Button
      >
    </template>
  </Dialog>
</template>
