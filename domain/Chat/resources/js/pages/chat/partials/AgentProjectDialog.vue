<script setup lang="ts">
import type { AgentOptionData } from "@generated/types/chat";
import type { ProjectLocationData } from "@library/CoreTypes";
import Button from "@library/Button";
import Dialog from "@library/Dialog";
import { computed, ref, shallowRef, watch } from "vue";
import { seenAgentProject, useAgentProject } from "../../../composables/useAgentProject";
import FilesChoice from "./FilesChoice.vue";
import ProjectPicker from "./ProjectPicker.vue";

const props = defineProps<{ agent: AgentOptionData }>();
const emit = defineEmits<{ close: [] }>();
const seen = shallowRef(seenAgentProject(props.agent));
const location = shallowRef<ProjectLocationData | null>(null);
const rows = shallowRef<ProjectLocationData[]>([]);
const picked = ref(false);
const mode = ref<"direct" | "worktree" | null>(seen.value.workspace?.mode ?? null);
const writesDirectly = ref(false);
const change = useAgentProject();

function matchesCurrent(place: ProjectLocationData): boolean {
  const current = seen.value.workspace;
  return current !== null && current.sourceType === place.sourceType && current.sourceId === place.sourceId;
}

const startingMode = computed(() =>
  location.value !== null && matchesCurrent(location.value) ? seen.value.workspace?.mode : undefined,
);
const shownChoice = computed(() => {
  const current = seen.value.workspace;
  return !picked.value && current !== null ? { label: current.project, machine: current.machine } : undefined;
});

function fillCurrent(): void {
  if (!picked.value && location.value === null) {
    location.value = rows.value.find(matchesCurrent) ?? null;
  }
}

function receiveRows(places: ProjectLocationData[]): void {
  rows.value = places;
  fillCurrent();
}

function choose(place: ProjectLocationData | null): void {
  picked.value = true;
  location.value = place;
  change.forget();
}

const reason = computed(() => {
  const current = seen.value.workspace;
  const place = location.value;

  if (place === null) {
    if (current === null) return "The agent has no project already.";
    return picked.value ? null : "The project is unchanged.";
  }

  if (matchesCurrent(place) && current?.mode === mode.value) return "The project and files mode are unchanged.";
  if (place.refusal !== null) return place.refusal;
  if (mode.value === "worktree" && !place.hasWorktree) return place.worktreeRefusal ?? "Worktree is unavailable.";
  if (mode.value === "direct" && !writesDirectly.value) return "Allow writes to use the project files.";
  if (mode.value === null) return "Choose how the agent works in the project's files.";

  return null;
});

watch([mode, writesDirectly], change.forget, { flush: "sync" });

function close(): void {
  if (!change.pending.value) emit("close");
}

function refreshSeen(): void {
  seen.value = seenAgentProject(props.agent);
  picked.value = false;
  location.value = null;
  mode.value = seen.value.workspace?.mode ?? null;
  writesDirectly.value = false;
  fillCurrent();
}

function save(): void {
  if (reason.value !== null) return;

  const place = location.value;
  if (place === null) {
    change.send(seen.value, { action: "unassign" }, () => emit("close"), refreshSeen);
    return;
  }

  change.send(seen.value, {
    action: "assign",
    place: `${place.sourceType}:${place.sourceId}:${mode.value}`,
    writes: writesDirectly.value,
  }, () => emit("close"), refreshSeen);
}

function cancelChange(): void {
  if (seen.value.changeId !== null) {
    change.send(seen.value, { action: "withdraw" }, () => emit("close"), refreshSeen);
  }
}
</script>

<template>
  <Dialog :open="true" :title="`${seen.name}'s project`" @close="close">
    <div class="space-y-3" data-agent-project-dialog>
      <ProjectPicker
        v-model:location="location"
        every-project
        :disabled="change.pending.value"
        :shown-choice="shownChoice"
        @choose="choose"
        @locations="receiveRows"
      />
      <template v-if="location !== null">
        <FilesChoice
        v-model:mode="mode"
        v-model:writes-directly="writesDirectly"
        :location="location"
        :agent-name="seen.name"
        :disabled="change.pending.value"
        :starting-mode="startingMode"
      />
      </template>
      <template v-if="seen.changeId !== null">
        <div class="space-y-1">
        <p class="m-0 text-small text-text-2" data-waiting-project>{{ seen.waitingLine }}</p>
        <p class="m-0 text-small text-text-3">It stays here. Its session was already asked to stop and may still end.</p>
        <Button :disabled="change.pending.value" data-withdraw-agent-project @click="cancelChange">Withdraw</Button>
      </div>
      </template>
      <p class="m-0 text-small text-text-3">
        <template v-if="seen.hasSession">Its running session ends. </template>
        Tasks and plans it holds in the project it leaves are released. Its memories go with it.
      </p>
      <template v-if="reason">
        <p class="m-0 text-small text-text-3" data-agent-project-reason>{{ reason }}</p>
      </template>
      <template v-if="change.refusal.value">
        <p class="m-0 text-small text-danger" role="alert">{{ change.refusal.value }}</p>
      </template>
    </div>
    <template #footer>
      <Button :disabled="change.pending.value" @click="close">Cancel</Button>
      <Button
        variant="primary"
        :disabled="change.pending.value || reason !== null"
        data-save-agent-project
        @click="save"
      >Save</Button>
    </template>
  </Dialog>
</template>
