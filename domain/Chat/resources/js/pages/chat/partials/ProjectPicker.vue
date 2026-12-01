<script setup lang="ts">
import Button from "@library/Button";
import Icon from "@library/Icon";
import ListBox from "@library/ListBox";
import MenuItem from "@library/MenuItem";
import Popover from "@library/Popover";
import SearchField from "@library/SearchField";
import { projectsPage } from "@library/sessionStarts";
import { useStartLocations } from "@library/useStartLocations";
import type { ProjectLocationData } from "@library/CoreTypes";
import { computed, nextTick, onMounted, ref, useId, useTemplateRef, watch } from "vue";

/** A searchable choice of project and machine, with No project first. */
const props = defineProps<{
    disabled: boolean;
    everyProject?: boolean;
    shownChoice?: { label: string; machine: string };
}>();
const location = defineModel<ProjectLocationData | null>("location", { required: true });

const emit = defineEmits<{ choose: [row: ProjectLocationData | null]; locations: [rows: ProjectLocationData[]] }>();

const listId = `project-picker-${useId()}`;
const noProjectId = `${listId}-none`;
const reader = useStartLocations({ everyProject: props.everyProject });
const search = ref("");
const isOpen = ref(false);
const activeId = ref<string | null>(null);
const field = useTemplateRef<InstanceType<typeof SearchField>>("field");
const trigger = useTemplateRef<InstanceType<typeof Button>>("trigger");
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");
const anchor = computed<HTMLElement | null>(() => trigger.value?.$el ?? null);

function rowId(row: ProjectLocationData): string {
    return `${listId}-${row.sourceType}-${row.sourceId}`;
}

async function open(): Promise<void> {
    if (props.disabled) {
        return;
    }

    if (location.value !== null) {
        activeId.value = rowId(location.value);
    } else {
        activeId.value = props.shownChoice ? null : noProjectId;
    }
    isOpen.value = true;
    await nextTick();
    field.value?.$el.querySelector("input")?.focus();
}

function toggle(): void {
    if (isOpen.value) {
        isOpen.value = false;

        return;
    }

    void open();
}

async function choose(row: ProjectLocationData | null): Promise<void> {
    location.value = row;
    emit("choose", row);
    isOpen.value = false;
    search.value = "";
    await nextTick();
    anchor.value?.focus();
}

watch(search, (words) => {
    activeId.value = null;
    reader.find(words);
});
watch(reader.locations, (rows) => emit("locations", rows));
onMounted(() => reader.find(""));
</script>

<template>
    <div class="space-y-1.5" data-project-picker>
        <Button
            ref="trigger"
            variant="bare"
            type="button"
            role="combobox"
            aria-label="Project"
            aria-haspopup="listbox"
            :aria-expanded="isOpen"
            :aria-controls="listId"
            :disabled="disabled"
            class="input flex h-7.5 w-full items-center gap-2 text-left disabled:opacity-60"
            data-project-combobox
            @click="toggle"
            @keydown.down.prevent="open"
        >
            <Icon name="folder" :size="14" class="flex-none text-text-3" />
            <template v-if="location !== null">
                <span class="min-w-0 flex-1 truncate">
                    <span class="text-text">{{ location.label }}</span>
                    <span class="ml-1.5 text-text-3">{{ location.machine }}</span>
                </span>
            </template>
            <template v-else-if="shownChoice">
                <span class="min-w-0 flex-1 truncate">
                    <span class="text-text">{{ shownChoice.label }}</span>
                    <span class="ml-1.5 text-text-3">{{ shownChoice.machine }}</span>
                </span>
            </template>
            <template v-else>
                <span class="flex-1 text-text">No project</span>
            </template>
            <Icon name="caret" :size="13" class="flex-none text-text-3" />
        </Button>
        <Popover v-model:open="isOpen" label="Projects" :anchor="anchor" :width="348" class="max-w-[calc(100vw-12px)]">
            <SearchField
                ref="field"
                v-model="search"
                label="Find a project"
                placeholder="Find a project"
                :controls="listId"
                :active-descendant="activeId ?? undefined"
                @keydown="list?.controlKeys($event)"
            />
            <ListBox
                :id="listId"
                ref="list"
                v-model:active-id="activeId"
                size="bare"
                label="Project"
                class="max-h-[300px] overflow-y-auto pb-1"
                data-project-rows
            >
                <template v-if="search.trim() === ''">
                    <MenuItem
                        :id="noProjectId"
                        option
                        :checked="location === null && !shownChoice"
                        data-project-none
                        @click="choose(null)"
                    >
                        <span class="text-text">No project</span>
                    </MenuItem>
                </template>
                <template v-for="row in reader.locations.value" :key="rowId(row)">
                    <MenuItem
                        :id="rowId(row)"
                        option
                        :checked="location !== null && rowId(location) === rowId(row)"
                        data-project-row
                        @click="choose(row)"
                    >
                        <span class="text-text">{{ row.label }}</span>
                        <span class="text-meta text-text-3">{{ row.machine }} · {{ row.environment }}</span>
                        <template v-if="row.refusal !== null" #trailing>
                            <span class="text-meta text-text-3" data-tag-unavailable>{{
                                row.isReady ? "Unlinked" : "Offline"
                            }}</span>
                        </template>
                    </MenuItem>
                </template>
            </ListBox>
            <template v-if="reader.isLoading.value">
                <p class="px-3 py-2 text-small text-text-3" role="status">Loading projects…</p>
            </template>
            <template v-else-if="reader.locations.value.length === 0">
                <p class="px-3 py-2 text-small text-text-3">No project matches.</p>
            </template>
            <div class="border-t border-line py-1">
                <MenuItem :href="projectsPage()" data-add-project>
                    <template #leading><Icon name="plus" :size="14" /></template>
                    <span class="text-text">Add a project</span>
                </MenuItem>
            </div>
            <template v-if="reader.nextCursor.value !== null">
                <div class="border-t border-line px-3 py-2">
                    <Button
                        variant="word"
                        :pending="reader.isLoading.value"
                        data-show-more-projects
                        @click="reader.showMore()"
                    >
                        Show more
                    </Button>
                </div>
            </template>
        </Popover>
        <template v-if="location === null && !shownChoice">
            <p class="m-0 text-small text-text-3" data-empty-folder>
                {{ reader.scratchFolderDescription.value }}
            </p>
        </template>
        <template v-else-if="location && location.refusal !== null">
            <p class="m-0 text-small text-danger" role="alert" data-project-refusal>
                {{ location.refusal }}
            </p>
        </template>
    </div>
</template>
