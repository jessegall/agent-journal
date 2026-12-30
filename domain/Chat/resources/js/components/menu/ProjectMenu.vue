<script setup lang="ts">
import { computed, ref, watch } from "vue";
import ComposerButton from "@components/button/ComposerButton.vue";
import Icon from "@components/icon/Icon.vue";
import MenuPanel from "@components/menu/MenuPanel.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { ProjectChoiceData } from "@generated/types/chat";
import type { CreationOptionData } from "@generated/types/core";
import ProjectChoiceItems from "./ProjectChoiceItems.vue";
import ProjectOptionItem from "./ProjectOptionItem.vue";
import ProjectWayItem from "./ProjectWayItem.vue";

/**
 * Where a chat works: one of your projects or none, a new one made in the menu, the other ways to add one, and the
 * project's own folder or a separate copy.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    projects: ProjectChoiceData[];
    extra?: CreationOptionData;
    chosen: string;
    folder: string;
    disabled?: boolean;
    emptyLabel?: string;
}>();

const emit = defineEmits<{
    choose: [project: string];
    chooseFolder: [folder: string];
    chooseExtra: [];
    adding: [];
}>();

const WIDTH = 300;

// ----------[ State ]----------

const isOpen = ref(false);
const words = ref("");

// ----------[ Composables ]----------

const dialog = useDialog();

// ----------[ Computed ]----------

const openable = computed(() => props.projects.filter((project) => !project.option.dialog));
const ways = computed(() => props.projects.filter((project) => project.option.dialog));
const project = computed(() => openable.value.find((candidate) => candidate.option.value === props.chosen));
const chosenOption = computed(() => project.value?.option);
const folders = computed(() => project.value?.folders ?? []);
const isSearching = computed(() => words.value.trim() !== "");

const note = computed(() => {
    const [matching] = folders.value;

    return matching && props.folder !== matching.value
        ? folders.value.find((candidate) => candidate.value === props.folder)?.label
        : null;
});

const workspaces = computed(() =>
    folders.value.map((choice) => ({
        value: choice.value,
        label: choice.label,
        disabled: choice.isUnavailable,
        hint: choice.note ?? undefined,
    })),
);

// ----------[ Watchers ]----------

watch(isOpen, () => {
    words.value = "";
});

// ----------[ Methods ]----------

function choose(value: string): void {
    isOpen.value = false;
    emit("choose", value);
}

function openWay(way: ProjectChoiceData): void {
    isOpen.value = false;
    emit("adding");

    if (way.option.dialog) dialog.open(way.option.dialog);
}

function leave(): void {
    isOpen.value = false;
    emit("adding");
}

function chooseExtra(): void {
    isOpen.value = false;
    emit("chooseExtra");
}
</script>

<template>
    <Popover v-model:open="isOpen" :label="translate('chat.frontend.project_menu.label')" :width="WIDTH" sheet-on-phone>
        <template #trigger="{ open, toggle, panelId }">
            <ComposerButton
                :label="chosenOption?.label ?? emptyLabel ?? translate('chat.frontend.project_menu.none')"
                :note="note"
                :expanded="open"
                :panel-id="panelId"
                :disabled="disabled"
                data-project-menu-trigger
                @click="toggle"
            >
                <template #leading>
                    <Icon :name="chosenOption?.icon ?? 'folder'" :size="13" class="text-text-3" />
                </template>
            </ComposerButton>
        </template>
        <MenuPanel :label="translate('chat.frontend.project_menu.label')" data-project-menu>
            <MenuSearch v-model="words" :label="translate('chat.frontend.project_menu.find')" />
            <ProjectChoiceItems
                :projects="openable"
                :chosen="chosen"
                :words="words"
                :empty-label="emptyLabel"
                @choose="choose"
            />
            <template v-if="ways.length > 0">
                <MenuSeparator />
            </template>
            <template v-for="way in ways" :key="way.option.value">
                <ProjectWayItem
                    :way="way"
                    :words="words"
                    @adding="emit('adding')"
                    @created="isOpen = false"
                    @open="openWay(way)"
                    @leave="leave"
                />
            </template>
            <template v-if="extra && !isSearching">
                <ProjectOptionItem :option="extra" @click="chooseExtra" />
            </template>
            <template v-if="workspaces.length > 1 && !isSearching">
                <MenuSeparator />
                <div class="p-1.5" data-workspace-switch>
                    <SegmentedControl
                        :label="translate('chat.frontend.project_menu.workspace')"
                        :items="workspaces"
                        :model-value="folder"
                        @update:model-value="emit('chooseFolder', String($event))"
                    />
                </div>
            </template>
        </MenuPanel>
    </Popover>
</template>
