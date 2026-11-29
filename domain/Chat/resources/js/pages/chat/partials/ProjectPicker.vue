<script setup lang="ts">
import Button from "@library/Button";
import Icon from "@library/Icon";
import ListBox from "@library/ListBox";
import MenuItem from "@library/MenuItem";
import Popover from "@library/Popover";
import SearchField from "@library/SearchField";
import { useStartLocations } from "@library/useStartLocations";
import type { ProjectLocationData } from "@library/CoreTypes";
import { computed, nextTick, onMounted, ref, useTemplateRef, watch } from "vue";

/**
 * New chat's Project: a combobox naming the chosen project and its machine, whose list opens on a layer above the
 * dialog with a search line, the start places a page at a time and Show more. The remembered one is preselected.
 */
const props = defineProps<{
  disabled: boolean;
  /** The source the last new chat started in, preselected once it is listed and ready. */
  remembered: { sourceType: string; sourceId: string } | null;
}>();
const location = defineModel<ProjectLocationData | null>("location", { required: true });
const emit = defineEmits<{ openConnectedProjects: [] }>();

const LIST_ID = "project-picker-rows";

const reader = useStartLocations();
const search = ref("");
const isOpen = ref(false);
const activeIndex = ref(0);
const trigger = useTemplateRef<InstanceType<typeof Button>>("trigger");
const anchor = computed<HTMLElement | null>(() => trigger.value?.$el ?? null);

const rows = computed(() => reader.locations.value);
const isLoadingFirst = computed(() => reader.isLoading.value && rows.value.length === 0 && reader.search.value === "");
const hasNoneReady = computed(
  () => !reader.isLoading.value && reader.search.value === "" && rows.value.every((row) => row.refusal !== null),
);
const activeRow = computed(() => rows.value[activeIndex.value]);
const activeRowId = computed({
  get: () => (activeRow.value === undefined ? null : rowId(activeRow.value)),
  set: (id) => {
    const index = rows.value.findIndex((row) => rowId(row) === id);

    if (index >= 0) {
      activeIndex.value = index;
    }
  },
});

function keyOf(row: ProjectLocationData): string {
  return `${row.sourceType}:${row.sourceId}`;
}

function rowId(row: ProjectLocationData): string {
  return `start-location-${row.sourceType}-${row.sourceId}`;
}

function isChosen(row: ProjectLocationData): boolean {
  return location.value !== null && keyOf(location.value) === keyOf(row);
}

function open(): void {
  if (props.disabled || isLoadingFirst.value) {
    return;
  }

  activeIndex.value = Math.max(0, rows.value.findIndex(isChosen));
  isOpen.value = true;
}

function toggle(): void {
  if (isOpen.value) {
    isOpen.value = false;

    return;
  }

  open();
}

function move(step: 1 | -1): void {
  const last = rows.value.length - 1;
  activeIndex.value = Math.max(0, Math.min(last, activeIndex.value + step));
}

/** Chooses the row, closes the list and gives the focus back to the combobox. */
async function choose(row: ProjectLocationData): Promise<void> {
  location.value = row;
  isOpen.value = false;
  await nextTick();
  anchor.value?.focus();
}

function chooseActive(): void {
  if (activeRow.value !== undefined) {
    void choose(activeRow.value);
  }
}

watch(search, (words) => {
  activeIndex.value = 0;
  reader.find(words);
});

watch(rows, (listed) => {
  const remembered = props.remembered;

  if (location.value !== null || remembered === null) {
    return;
  }

  const match = listed.find((row) => row.sourceType === remembered.sourceType && row.sourceId === remembered.sourceId);

  if (match !== undefined && match.refusal === null) {
    location.value = match;
  }
});

// The first page is read once, so the remembered project is chosen and the combobox knows whether any is ready.
onMounted(() => reader.find(""));
</script>

<template>
  <div class="space-y-1.5" data-project-picker>
    <template v-if="hasNoneReady">
      <div class="flex items-center gap-2.5" data-no-project-ready>
        <Icon name="alert" :size="14" />
        <b class="text-title font-medium text-text">No project is ready</b>
        <span class="flex-1"></span>
        <Button data-open-connected-projects @click="emit('openConnectedProjects')">Open Connected projects</Button>
      </div>
    </template>
    <template v-else>
      <Button
        ref="trigger"
        variant="bare"
        type="button"
        role="combobox"
        aria-label="Project"
        aria-haspopup="listbox"
        :aria-expanded="isOpen"
        :aria-controls="LIST_ID"
        :disabled="disabled || isLoadingFirst"
        class="input flex h-7.5 w-full items-center gap-2 text-left disabled:opacity-60"
        data-project-combobox
        @click="toggle"
        @keydown.down.prevent="open"
      >
        <Icon name="folder" :size="14" class="flex-none text-text-3" />
        <template v-if="isLoadingFirst">
          <span class="flex-1 text-text-3" role="status">Loading projects…</span>
        </template>
        <template v-else-if="location !== null">
          <span class="min-w-0 flex-1 truncate">
            <span class="text-text">{{ location.label }}</span>
            <span class="ml-1.5 text-text-3">{{ location.machine }}</span>
          </span>
        </template>
        <template v-else>
          <span class="flex-1 text-text-3">Choose a project</span>
        </template>
        <Icon name="caret" :size="13" class="flex-none text-text-3" />
      </Button>
      <Popover v-model:open="isOpen" label="Projects" :anchor="anchor" :width="420">
        <SearchField
          v-model="search"
          label="Find a project"
          placeholder="Search by project, machine or environment"
          :controls="LIST_ID"
          :active-descendant="activeRow ? rowId(activeRow) : undefined"
          @move="move"
          @run="chooseActive"
        />
        <ListBox
          :id="LIST_ID"
          v-model:active-id="activeRowId"
          size="bare"
          label="Project"
          class="max-h-[300px] overflow-y-auto pb-1"
          data-project-rows
        >
          <template v-for="row in rows" :key="keyOf(row)">
            <MenuItem :id="rowId(row)" option :checked="isChosen(row)" data-project-row @click="choose(row)">
              <span class="text-text">{{ row.label }}</span>
              <span class="text-meta text-text-3">{{ row.machine }} · {{ row.environment }}</span>
              <template v-if="row.refusal !== null" #trailing>
                <span class="text-meta text-text-3" data-tag-unavailable>{{ row.isReady ? "Unlinked" : "Offline" }}</span>
              </template>
            </MenuItem>
          </template>
        </ListBox>
        <template v-if="reader.nextCursor.value !== null">
          <div class="border-t border-line px-3 py-2">
            <Button variant="word" :pending="reader.isLoading.value" data-show-more-projects @click="reader.showMore()">{{
              reader.isLoading.value ? "Loading more…" : "Show more"
            }}</Button>
          </div>
        </template>
      </Popover>
      <template v-if="location !== null && location.refusal !== null">
        <p class="m-0 text-small text-danger" role="alert" data-project-refusal>{{ location.refusal }}</p>
      </template>
    </template>
  </div>
</template>
