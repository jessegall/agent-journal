<script setup lang="ts">
import { computed } from "vue";
import Icon from "@/components/library/Icon.vue";
import MenuGroup from "@/components/library/MenuGroup.vue";
import MenuItem from "@/components/library/MenuItem.vue";
import MenuSeparator from "@/components/library/MenuSeparator.vue";
import MenuTrigger from "@/components/library/MenuTrigger.vue";
import { projectLabel, useProject } from "@/composables/useProject";

/**
 * The topbar's project menu, as the Home v6 design draws it: a pill with the tab's choice, and under a Projects heading
 * All projects first, then each project by its label. It is drawn only for the owner, to whom projects are offered.
 */
const { projects, isOffered, selected, choose } = useProject();
const buttonLabel = computed(() =>
    selected.value === null ? "All projects" : projectLabel(selected.value, projects.value),
);
</script>

<template>
    <template v-if="isOffered">
        <MenuTrigger variant="pill" :label="buttonLabel" title="Choose the project you see" data-project-menu>
            <template #leading>
                <Icon name="docs" :size="14" class="text-text-3" />
            </template>
            <MenuGroup label="Projects">
                <MenuItem radio :checked="selected === null" @click="choose(null)">
                    <span>All projects</span>
                    <span class="text-badge text-text-3">every project and Global</span>
                </MenuItem>
            </MenuGroup>
            <MenuSeparator />
            <template v-for="project in projects" :key="project.id">
                <MenuItem radio :checked="selected?.id === project.id" @click="choose(project.id)">{{
                    projectLabel(project, projects)
                }}</MenuItem>
            </template>
        </MenuTrigger>
    </template>
</template>
