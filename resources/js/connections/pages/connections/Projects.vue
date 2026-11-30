<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import EmptyState from "@/components/library/EmptyState.vue";
import ListPager from "@/components/library/ListPager.vue";
import ListReaderLayout from "@/components/library/ListReaderLayout.vue";
import ListRow from "@/components/library/ListRow.vue";
import PageHeader from "@/components/library/PageHeader.vue";
import SettingGroup from "@/components/library/SettingGroup.vue";
import { useListQuery } from "@/composables/useListQuery";
import type { ProjectsPage } from "@/generated/types/core";
import ProjectAgentAccess from "./partials/ProjectAgentAccess.vue";

/**
 * The owner's projects, and the one shown beside them: the agents working in it, and the others to assign to it.
 */
defineProps<{
  projects: NonNullable<ProjectsPage["projects"]>;
  shown: ProjectsPage["shown"];
}>();
const { visit } = useListQuery();

setLayoutProps({ title: "Projects" });
</script>

<template>
  <template v-if="projects.length === 0">
    <div class="relative h-full">
      <EmptyState title="No projects" text="Link a project to give it agents." icon="folder" fill />
    </div>
  </template>
  <template v-else>
    <ListReaderLayout :narrow-shows="shown ? 'reader' : 'list'" :back="{ href: '?', label: 'Projects' }">
      <template #top>
        <PageHeader title="Projects" :count="projects.length" />
      </template>
      <template #list>
        <ul role="list" data-projects>
          <template v-for="project in projects" :key="project.id">
            <li>
              <ListRow
                opens
                :selected="project.id === shown?.project.id"
                @click="visit({ shown: project.id, assignedPage: null, otherPage: null })"
              >
                <template #title>{{ project.label }}</template>
              </ListRow>
            </li>
          </template>
        </ul>
      </template>
      <template #reader>
        <template v-if="shown">
          <article class="space-y-4 p-4" data-project-reader>
            <h2 class="text-title font-semibold">{{ shown.project.label }}</h2>
            <section>
              <h3 class="mb-2 font-medium">Agents in this project</h3>
              <template v-if="shown.assigned.agents.length === 0">
                <p class="text-small text-text-3">No agent works in this project.</p>
              </template>
              <SettingGroup label="Agents in this project">
                <template v-for="agent in shown.assigned.agents" :key="agent.id">
                  <ProjectAgentAccess :agent="agent" :project="shown.project" />
                </template>
              </SettingGroup>
              <ListPager :page="shown.assigned.page" :last-page="shown.assigned.lastPage" parameter="assignedPage" />
            </section>
            <section>
              <h3 class="mb-2 font-medium">Assign an agent</h3>
              <template v-if="shown.places.length === 0">
                <p class="text-small text-text-3">This project has no place an agent can work in now.</p>
              </template>
              <template v-else-if="shown.others.agents.length === 0">
                <p class="text-small text-text-3">There are no other agents to assign.</p>
              </template>
              <template v-else>
                <SettingGroup label="Assign an agent">
                  <template v-for="agent in shown.others.agents" :key="agent.id">
                    <ProjectAgentAccess :agent="agent" :project="shown.project" :places="shown.places" />
                  </template>
                </SettingGroup>
                <ListPager :page="shown.others.page" :last-page="shown.others.lastPage" parameter="otherPage" />
              </template>
              <template v-if="shown.hasMorePlaces">
                <p class="text-small text-text-3">
                  Only the first 100 places are shown. Use the agent’s Project menu to search all places.
                </p>
              </template>
            </section>
          </article>
        </template>
        <template v-else>
          <EmptyState title="Choose a project to see its agents." />
        </template>
      </template>
    </ListReaderLayout>
  </template>
</template>
