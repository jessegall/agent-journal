<script setup lang="ts">
import Avatar from "@kit/Avatar";
import Button from "@kit/Button";
import Icon from "@kit/Icon";
import { accountsPage } from "@kit/sessionStarts";
import { computed } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { useStartChoice } from "../../../composables/useStartChoice";
import StartChoiceFields from "./StartChoiceFields.vue";

/**
 * The start picker in place of the composer of an ended chat: the drivers with a signed-in
 * account as big cards, each naming its account, then the account when there are several, the model and the effort,
 * then Start or Enter. Arrow keys move within a group. With no account signed in it offers only Add an account.
 */
const props = defineProps<{ agent: AgentOptionData }>();

const choice = useStartChoice(() => props.agent);
// A start in progress and a failed one come from the agent's status in the props, so a reload shows them as they are.
const isStarting = computed(
  () => choice.isSending.value || ["starting", "verifying"].includes(props.agent.status.sessionState),
);
const title = computed(() => `Start ${props.agent.name} again`);
const subtitle = computed(() =>
  choice.isAsLastTime.value
    ? "As last time. Change anything, or Start; the new session reads this chat first."
    : "Choose what runs it; your first message goes after it starts.",
);
// The reason the agent's last start was refused, or the one this picker's start was refused with.
const failure = computed(
  () =>
    choice.refusal.value ??
    (["failed", "refused"].includes(props.agent.status.sessionState) ? props.agent.status.reason : null),
);

</script>

<template>
  <div
    class="rounded-composer border border-border-3 bg-bg px-4 pt-3.5 pb-3"
    role="group"
    aria-label="Start a session"
    data-start-picker
  >
    <template v-if="choice.startable.value.length === 0">
      <div class="flex items-center gap-2.5">
        <Icon name="users" :size="14" />
        <div>
          <b class="block text-title font-medium text-text">No account is signed in</b>
          <small class="block text-small text-text-3">A session needs a signed-in driver account.</small>
        </div>
      </div>
      <div class="mt-3.5 flex items-center gap-2.5 border-t border-line pt-3">
        <span class="flex-1 text-small text-text-3">Add one; this chat offers it here once it is signed in.</span>
        <Button variant="primary" :href="accountsPage.url()" data-add-account>Add an account</Button>
      </div>
    </template>
    <template v-else>
      <div class="flex items-center gap-2.5">
        <Avatar :participant="{ kind: 'agent', driver: choice.chosen.value?.family ?? '' }" />
        <div>
          <b class="block text-title font-medium text-text" data-start-title>{{ title }}</b>
          <small class="mt-0.5 block text-small text-text-3">{{ subtitle }}</small>
        </div>
      </div>

      <StartChoiceFields :choice="choice" :disabled="isStarting" @submit="choice.start()" />

      <div class="mt-3.5 flex items-center gap-2.5 border-t border-line pt-3">
        <template v-if="failure && !isStarting">
          <span class="flex flex-1 flex-wrap items-center gap-1.5 text-small text-danger" role="alert" data-start-failure>
            <Icon name="alert" :size="14" />The start failed: {{ failure }}.
            <span class="text-text-3">Nothing was lost; change a choice, or Start again.</span>
          </span>
        </template>
        <template v-else>
          <span class="flex-1 text-small text-text-3" :role="isStarting ? 'status' : undefined">{{
            isStarting
              ? "Starting the session…"
              : [choice.chosen.value?.label, choice.model.value, choice.effort.value && `${choice.effort.value} effort`]
                  .filter(Boolean)
                  .join(" · ") + " · Enter starts it"
          }}</span>
        </template>
        <Button
          variant="primary"
          :pending="isStarting"
          :disabled="!choice.chosen.value || choice.accountId.value === null"
          data-start
          @click="choice.start()"
          >{{ failure ? "Start again" : "Start" }}</Button
        >
      </div>
    </template>
  </div>
</template>
