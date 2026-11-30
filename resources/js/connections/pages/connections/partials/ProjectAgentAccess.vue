<script setup lang="ts">
import { ref } from "vue";
import ConfirmAction from "@/components/library/ConfirmAction.vue";
import SegmentedControl from "@/components/library/SegmentedControl.vue";
import Select from "@/components/library/Select.vue";
import SettingRow from "@/components/library/SettingRow.vue";
import { keyedPost } from "@/framework/keyedPost";
import { newRequestId } from "@/library/requestId";
import { access } from "@/routes/agents/project";
import type { PlaceChoice, ProjectAgentRow } from "@/generated/types/core";

/**
 * One agent beside the project shown: Unassign for an agent in it; for any other agent a place, Read only or Writes
 * (read only first, so writes are chosen on purpose), and Assign. Each asks once before it changes the agent.
 */
const props = defineProps<{
  agent: ProjectAgentRow;
  project: { id: string; label: string };
  places?: PlaceChoice[];
}>();

const CONSEQUENCES =
  "A running session ends. Tasks and plans it holds in the project it leaves are released. Its memories go with it.";
const ADDITION = "It keeps its other projects. A running session gets the project once it ends.";

const place = ref<string | null>(null);
const setting = ref<"read_only" | "writable">("read_only");
const pending = ref(false);
const refusal = ref<string | null>(null);

function send(body: Record<string, string | number>): void {
  pending.value = true;
  refusal.value = null;
  keyedPost(access.url(props.agent.id), body, newRequestId(), {
    onAccepted: () => undefined,
    onRefused: (reason) => (refusal.value = reason),
    onUncertain: () => (refusal.value = "The change may not have been saved; read the page again."),
    onFinish: () => (pending.value = false),
  });
}

function assign(): void {
  if (place.value === null) return;
  send({ seenRevision: props.agent.projectRevision, project: props.project.id, place: place.value, access: setting.value });
}

function unassign(): void {
  send({ seenRevision: props.agent.projectRevision, project: props.project.id, access: "off" });
}
</script>

<template>
  <SettingRow :title="agent.name" :hint="agent.line" :data-project-agent="agent.id">
    <template v-if="places === undefined">
      <ConfirmAction
        label="Unassign"
        :question="`Unassign ${agent.name} from ${project.label}? ${CONSEQUENCES}`"
        confirm-label="Unassign"
        :pending="pending"
        @confirm="unassign"
      />
    </template>
    <template v-else>
      <div class="flex flex-wrap items-center gap-2">
        <Select
          v-model="place"
          :options="places.map((choice) => ({ value: choice.key, label: choice.label }))"
          placeholder="Choose a place"
        />
        <SegmentedControl
          v-model="setting"
          label="Access"
          :items="[
            { value: 'read_only', label: 'Read only' },
            { value: 'writable', label: 'Writes' },
          ]"
        />
        <ConfirmAction
          label="Assign"
          :question="`Assign ${agent.name} to ${project.label}? ${ADDITION}`"
          confirm-label="Assign"
          :pending="pending || place === null"
          @confirm="assign"
        />
      </div>
    </template>
    <template v-if="refusal">
      <p role="alert" class="text-small text-danger">{{ refusal }}</p>
    </template>
  </SettingRow>
</template>
