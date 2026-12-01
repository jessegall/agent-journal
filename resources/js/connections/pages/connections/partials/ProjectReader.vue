<script setup lang="ts">
import { computed } from "vue";
import ListPager from "@library/ListPager";
import SettingGroup from "@library/SettingGroup";
import type { ProjectReader } from "@library/CoreTypes";
import ProjectAgentAccess from "./ProjectAgentAccess.vue";

/**
 * One project read beside the list: the agents working in it, and the other agents to assign to one of its places.
 */
const props = defineProps<{ reader: ProjectReader }>();
const project = computed(() => props.reader.project);
const assigned = computed(() => props.reader.assigned);
const others = computed(() => props.reader.others);
const places = computed(() => props.reader.places);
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
                    <ProjectAgentAccess :agent="agent" :project="project" />
                </template>
            </SettingGroup>
            <ListPager :page="assigned.page" :last-page="assigned.lastPage" parameter="assignedPage" />
        </section>
        <section>
            <h3 class="mb-2 font-medium">Assign an agent</h3>
            <template v-if="places.length === 0">
                <p class="text-small text-text-3">This project has no place an agent can work in now.</p>
            </template>
            <template v-else-if="others.agents.length === 0">
                <p class="text-small text-text-3">There are no other agents to assign.</p>
            </template>
            <template v-else>
                <SettingGroup label="Assign an agent">
                    <template v-for="agent in others.agents" :key="agent.id">
                        <ProjectAgentAccess :agent="agent" :project="project" :places="places" />
                    </template>
                </SettingGroup>
                <ListPager :page="others.page" :last-page="others.lastPage" parameter="otherPage" />
            </template>
            <template v-if="reader.hasMorePlaces">
                <p class="text-small text-text-3">
                    Only the first 100 places are shown. Use the agent’s Project menu to search all places.
                </p>
            </template>
        </section>
    </article>
</template>
