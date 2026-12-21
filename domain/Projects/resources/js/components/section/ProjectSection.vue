<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import ProjectRow from "./ProjectRow.vue";
import ProjectSwitch from "./ProjectSwitch.vue";
import type { ProjectSectionData } from "@generated/types/projects";

/**
 * A section of a project's page: its title and how many it holds, its action or its switch at the right of the head, a line on
 * what it is about and its rows.
 */

// ----------[ Setup ]----------

defineProps<{
    section: ProjectSectionData;
    isOutlined?: boolean;
}>();
</script>

<template>
    <div class="px-6 py-4" :data-project-section="section.title">
        <TitledSection :title="section.title" :level="3" :count="section.count" compact>
            <template #aside>
                <template v-if="section.action"><PageActionButton :action="section.action" size="touch" /></template>
                <template v-if="section.switch">
                    <ProjectSwitch :title="section.title" :state="section.switch" />
                </template>
            </template>
            <template v-if="section.text">
                <p class="text-small text-pretty text-text-3" v-text="section.text" />
            </template>
            <template v-if="section.rows.length > 0">
                <ul class="divide-y divide-line">
                    <template v-for="row in section.rows" :key="row.key">
                        <ProjectRow :row="row" :is-outlined="isOutlined" />
                    </template>
                </ul>
            </template>
        </TitledSection>
    </div>
</template>
