<script setup lang="ts">
import { useAppContext } from "@kit/appContext";
import { keyedPost } from "@kit/keyedPost";
import { newRequestId } from "@kit/requestId";
import { changeAgentEffort, changeAgentModel } from "@kit/sessionStarts";
import type { AgentOptionData } from "@generated/types/chat";
import { computed, ref } from "vue";

/**
 * The Model and Effort of the agent's session, under its menu's header: only the models and efforts its driver offers,
 * and a change says when it applies, from the agent's next turn while it works, else from its next session.
 */
const props = defineProps<{ agent: AgentOptionData }>();

const { drivers } = useAppContext();
const look = computed(() => drivers.value.find((each) => each.family === props.agent.sessionDriver));
const models = computed(() => look.value?.models ?? []);
const efforts = computed(() => look.value?.efforts ?? []);
const changed = ref<string | null>(null);
const refusal = ref<string | null>(null);

function change(setting: "model" | "effort", value: string): void {
  const sessionId = props.agent.sessionId;

  if (sessionId === null || value === "") {
    return;
  }

  const key = newRequestId();
  const route = setting === "model" ? changeAgentModel : changeAgentEffort;
  const when = props.agent.status.sessionState === "working" ? "from its next turn" : "from its next session";
  refusal.value = null;
  keyedPost(route.url(props.agent.id), { requestId: key, sessionId, [setting]: value }, key, {
    onAccepted: () => {
      changed.value = `You changed ${props.agent.name} to ${setting === "effort" ? `${value} effort` : value} · ${when}`;
    },
    onRefused: (reason) => (refusal.value = reason ?? `The ${setting} was not changed.`),
    onUncertain: () => (refusal.value = `We could not confirm the ${setting} changed.`),
    onFinish: () => undefined,
  });
}
</script>

<template>
  <div v-if="agent.sessionId !== null && look" class="flex flex-wrap items-center gap-2 px-3 py-2" data-agent-run-settings>
    <label class="flex items-center gap-1.5 text-small text-text-3">
      Model
      <select
        class="rounded-field border border-border bg-surface px-1.5 py-0.5 text-small text-text"
        :value="agent.sessionModel ?? ''"
        data-agent-model
        @change="change('model', ($event.target as HTMLSelectElement).value)"
      >
        <option v-for="model in models" :key="model" :value="model">{{ model }}</option>
      </select>
    </label>
    <label class="flex items-center gap-1.5 text-small text-text-3">
      Effort
      <select
        class="rounded-field border border-border bg-surface px-1.5 py-0.5 text-small text-text"
        :value="agent.sessionEffort ?? ''"
        data-agent-effort
        @change="change('effort', ($event.target as HTMLSelectElement).value)"
      >
        <option v-for="effort in efforts" :key="effort" :value="effort">{{ effort }}</option>
      </select>
    </label>
    <p v-if="changed" class="m-0 w-full text-small text-text-3" role="status" data-agent-run-change>{{ changed }}</p>
    <p v-if="refusal" class="m-0 w-full text-small text-danger" role="alert">{{ refusal }}</p>
  </div>
</template>
