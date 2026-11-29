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
 * The New chat dialog's Project: a searchable list of start places by project, machine and environment; the remembered
 * one is preselected once it is listed and ready.
 */
const props = defineProps<{
  disabled: boolean;
  /** The source the last new chat started in, preselected once it is listed and ready. */
  remembered: { sourceType: string; sourceId: string } | null;
}>();
const location = defineModel<ProjectLocationData | null>("location", { required: true });
const emit = defineEmits<{ submit: []; openConnectedProjects: [] }>();

const reader = useStartLocations();
const search = ref("");

const choosable = computed(() => reader.locations.value.filter((row) => row.refusal === null));
const hasNoneReady = computed(() => !reader.isLoading.value && reader.search.value === "" && choosable.value.length === 0);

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

  location.value = row;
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

  </div>
</template>
