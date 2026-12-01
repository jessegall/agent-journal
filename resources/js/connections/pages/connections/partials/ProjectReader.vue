<script setup lang="ts">
import { computed } from "vue";
import ListPager from "@library/ListPager";
import SettingGroup from "@library/SettingGroup";
import SettingRow from "@library/SettingRow";
import type { ProjectReader } from "@library/CoreTypes";

/**
 * One project read beside the list: the agents working in it, each with how it holds the project.
 */
const props = defineProps<{ reader: ProjectReader }>();
const project = computed(() => props.reader.project);
const assigned = computed(() => props.reader.assigned);
</script>

<template>
    <article class="space-y-4 p-4" data-project-reader>
        <h2 class="text-title font-semibold">{{ project.label }}</h2>
        <section>
            <h3 class="mb-2 font-medium">Agents in this project</h3>
            <template v-if="assigned.agents.length === 0">
                <p class="text-small text-text-3">No agent works in this project.</p>
            </template>
            <SettingGroup label="Agents in this project">
                <template v-for="agent in assigned.agents" :key="agent.id">
                    <SettingRow :title="agent.name" :hint="agent.line" data-project-agent />
                </template>
            </SettingGroup>
            <ListPager :page="assigned.page" :last-page="assigned.lastPage" parameter="assignedPage" />
        </section>
    </article>
</template>
