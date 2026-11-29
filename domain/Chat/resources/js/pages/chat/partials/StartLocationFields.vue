<script setup lang="ts">
import Button from "@kit/Button";
import Icon from "@kit/Icon";
import Input from "@kit/Input";
import ListBox from "@kit/ListBox";
import MenuItem from "@kit/MenuItem";
import { useStartLocations } from "@kit/useStartLocations";
import type { ProjectLocationData } from "@kit/CoreTypes";
import { computed, onMounted, ref, watch } from "vue";

/**
 * The New chat dialog's Project and Files: a searchable list of start places by project, machine and environment, and
 * how the agent works in their files: directly after an explicit yes, or in a worktree where the folder has a Git
 * commit. Changing the project clears what no longer fits and says why.
 */
const props = defineProps<{
  agentName: string;
  disabled: boolean;
  /** The source the last new chat started in, preselected once it is listed and ready. */
  remembered: { sourceType: string; sourceId: string; workspaceMode: string | null } | null;
}>();
const location = defineModel<ProjectLocationData | null>("location", { required: true });
const mode = defineModel<"direct" | "worktree" | null>("mode", { required: true });
const writesDirectly = defineModel<boolean>("writesDirectly", { required: true });
const emit = defineEmits<{ submit: []; openConnectedProjects: [] }>();

const reader = useStartLocations();
const search = ref("");
const notice = ref<string | null>(null);

const choosable = computed(() => reader.locations.value.filter((row) => row.refusal === null));
const hasNoneReady = computed(() => !reader.isLoading.value && reader.search.value === "" && choosable.value.length === 0);
const worktreeName = computed(() => {
  const project = location.value?.label ?? "the project";
  const agent = props.agentName.toLowerCase().replace(/\s+/g, "-");

  return { branch: `journal/${agent}`, folder: `${project}/.journal/worktrees/${agent}` };
});

function keyOf(row: ProjectLocationData): string {
  return `${row.sourceType}:${row.sourceId}`;
}

function rowId(row: ProjectLocationData): string {
  return `start-location-${row.sourceType}-${row.sourceId}`;
}

const chosenRowId = computed(() => (location.value === null ? null : rowId(location.value)));

function isChosen(row: ProjectLocationData): boolean {
  return location.value !== null && keyOf(location.value) === keyOf(row);
}

function choose(row: ProjectLocationData): void {
  if (row.refusal !== null || props.disabled) {
    return;
  }

  const changed = location.value !== null && keyOf(location.value) !== keyOf(row);
  location.value = row;

  if (!changed) {
    return;
  }

  const reasons: string[] = [];

  if (writesDirectly.value) {
    writesDirectly.value = false;
    reasons.push("confirm writing directly again for this project");
  }

  if (mode.value === "worktree" && !row.hasWorktree) {
    mode.value = null;
    reasons.push(`a Git worktree is not available here: ${row.worktreeRefusal ?? "no Git folder"}`);
  }

  notice.value = reasons.length ? `Project changed: ${reasons.join("; ")}.` : null;
}

/** Up and Down move the choice through the rows that can be chosen; Enter starts. */
function move(event: KeyboardEvent): void {
  if (event.key === "Enter") {
    event.preventDefault();
    emit("submit");

    return;
  }

  if (event.key !== "ArrowDown" && event.key !== "ArrowUp") {
    return;
  }

  event.preventDefault();
  const rows = choosable.value;

  if (!rows.length) {
    return;
  }

  const current = rows.findIndex(isChosen);
  const step = event.key === "ArrowDown" ? 1 : -1;
  choose(rows[(current + step + rows.length) % rows.length]);
}

watch(search, (words) => reader.find(words));

watch(
  () => reader.locations.value,
  (rows) => {
    const remembered = props.remembered;

    if (location.value !== null || remembered === null) {
      return;
    }

    const match = rows.find((row) => row.sourceType === remembered.sourceType && row.sourceId === remembered.sourceId);

    if (match && match.refusal === null) {
      location.value = match;
      // Only a remembered worktree is preselected, where it still fits; working directly always asks again.
      mode.value = remembered.workspaceMode === "worktree" && match.hasWorktree ? "worktree" : null;
    }
  },
);

onMounted(() => reader.find(""));
</script>

<template>
  <div class="space-y-3" data-start-location-fields>
    <fieldset class="m-0 border-0 p-0" :disabled="disabled">
      <legend class="mb-1 text-small text-text-3">Project</legend>
      <Input v-model="search" placeholder="Search by project, machine or environment" data-project-search @keydown="move" />
      <p v-if="reader.isLoading.value && !reader.locations.value.length" class="m-0 text-small text-text-3" role="status">
        Loading…
      </p>
      <div v-else-if="hasNoneReady" class="flex items-center gap-2.5" data-no-project-ready>
        <Icon name="alert" :size="14" />
        <b class="text-title font-medium text-text">No project is ready</b>
        <span class="flex-1"></span>
        <Button data-open-connected-projects @click="emit('openConnectedProjects')">Open Connected projects</Button>
      </div>
      <ListBox v-else label="Project" size="bare" :active-id="chosenRowId" data-project-rows>
        <template v-for="row in reader.locations.value" :key="keyOf(row)">
          <MenuItem
            :id="rowId(row)"
            option
            :checked="isChosen(row)"
            :disabled="row.refusal !== null"
            :title="row.refusal ?? undefined"
            data-project-row
            @click="choose(row)"
          >
            <span class="font-medium text-text">{{ row.label }}</span>
            <span class="text-small text-text-3">
              {{ row.machine }} · {{ row.environment }} · {{ row.hasWorktree ? "Git" : row.worktreeRefusal }}
            </span>
            <template #trailing>
              <span v-if="row.sourceType === 'installation'" class="text-small text-text-3" data-tag-journal>On the journal</span>
              <span v-if="row.refusal !== null" class="text-small text-danger" data-tag-unavailable>{{
                row.isReady ? "Unlinked" : "Offline"
              }}</span>
            </template>
          </MenuItem>
        </template>
      </ListBox>
      <Button
        v-if="reader.nextCursor.value !== null"
        :pending="reader.isLoading.value"
        data-show-more-projects
        @click="reader.showMore()"
        >{{ reader.isLoading.value ? "Loading more…" : "Show 6 more" }}</Button
      >
    </fieldset>

    <fieldset v-if="location" class="m-0 space-y-2 border-0 p-0" :disabled="disabled" data-files-choice>
      <legend class="mb-1 text-small text-text-3">Files</legend>
      <div class="rounded border border-border p-2" data-files-direct>
        <label class="block">
          <Input choice="radio" name="files" :checked="mode === 'direct'" data-mode-direct @change="mode = 'direct'" />
          Use the project files directly
          <span class="block text-small text-text-3">
            {{ agentName }} edits the files you edit, at the same time; nothing keeps its changes apart from yours.
          </span>
        </label>
        <label v-if="mode === 'direct'" class="mt-1 flex items-center gap-1.5 text-small" data-writes-directly>
          <Input
            choice="checkbox"
            :checked="writesDirectly"
            @change="writesDirectly = ($event.target as HTMLInputElement).checked"
          />
          Let {{ agentName }} write in these files directly
        </label>
      </div>
      <label
        class="block rounded border border-border p-2"
        :class="{ 'opacity-50': !location.hasWorktree }"
        :title="location.hasWorktree ? undefined : location.worktreeRefusal ?? undefined"
        data-files-worktree
      >
        <Input
          choice="radio"
          name="files"
          :checked="mode === 'worktree'"
          :disabled="!location.hasWorktree"
          data-mode-worktree
          @change="mode = 'worktree'"
        />
        Use a Git worktree
        <span class="block text-small text-text-3">
          <template v-if="location.hasWorktree">
            Its own branch {{ worktreeName.branch }} in {{ worktreeName.folder }}, from the last commit.
          </template>
          <template v-else>{{ location.worktreeRefusal }}</template>
        </span>
      </label>
    </fieldset>
    <p v-if="notice" class="m-0 text-small text-text-3" role="status" data-location-notice>{{ notice }}</p>
  </div>
</template>
