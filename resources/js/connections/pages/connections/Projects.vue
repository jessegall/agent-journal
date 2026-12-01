<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import { useListQuery } from "@library/useListQuery";
import type { ProjectsPage } from "@library/CoreTypes";
import ProjectReader from "./partials/ProjectReader.vue";

/**
 * The owner's projects, and the one shown beside them: the agents working in it, and the others to assign to it.
 */
defineProps<{
    projects: NonNullable<ProjectsPage["projects"]>;
    shown: ProjectsPage["shown"];
    linkProjectUrl: ProjectsPage["linkProjectUrl"];
}>();
const { visit } = useListQuery();

setLayoutProps({ title: "Projects" });
</script>

<template>
    <template v-if="projects.length === 0">
        <div class="relative h-full">
            <EmptyState title="No projects" text="Link a project to give it agents." icon="folder" fill>
                <Button size="small" :href="linkProjectUrl" data-link-project>Link a project</Button>
            </EmptyState>
        </div>
    </template>
    <template v-else>
        <ListReaderLayout :narrow-shows="shown ? 'reader' : 'list'" :back="{ href: '?', label: 'Projects' }">
            <template #top>
                <PageHeader title="Projects" :count="projects.length">
                    <template #actions>
                        <Button size="small" :href="linkProjectUrl" data-link-project>Link a project</Button>
                    </template>
                </PageHeader>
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
                    <ProjectReader :reader="shown" />
                </template>
                <template v-else>
                    <EmptyState title="Choose a project to see its agents." />
                </template>
            </template>
        </ListReaderLayout>
    </template>
</template>
