<script setup lang="ts">
import { computed } from "vue";
import type { ShellData } from "@/generated/types/all";
import Icon from "@components/icon/Icon.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemSub from "@components/menu/MenuItemSub.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import MenuTrigger from "@components/menu/MenuTrigger.vue";
import { projectLabel, useProject } from "@/composables/useProject";

/**
 * The topbar's project menu, as the Home v6 design draws it: a pill with the tab's choice, and under a Projects heading
 * All projects first, then each project by its label. It is drawn only for the owner, to whom projects are offered.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    shell: ShellData;
}>();

// ----------[ Composables ]----------

const { projects, isOffered, selected, choose } = useProject();

// ----------[ Computed ]----------

const buttonLabel = computed(() =>
    selected.value === null ? props.shell.allProjects : projectLabel(selected.value, projects.value),
);
</script>

<template>
    <template v-if="isOffered">
        <MenuTrigger variant="pill" :label="buttonLabel" :title="shell.chooseProjectLabel" data-project-menu>
            <template #leading>
                <Icon name="docs" :size="14" class="text-text-3" />
            </template>
            <MenuGroup :label="shell.projectsLabel">
                <MenuItem radio :checked="selected === null" @click="choose(null)">
                    <span>{{ shell.allProjects }}</span>
                    <MenuItemSub>{{ shell.allProjectsHint }}</MenuItemSub>
                </MenuItem>
            </MenuGroup>
            <MenuSeparator />
            <template v-for="project in projects" :key="project.id">
                <MenuItem radio :checked="selected?.id === project.id" @click="choose(project.id)">
                    {{ projectLabel(project, projects) }}
                </MenuItem>
            </template>
        </MenuTrigger>
    </template>
</template>
