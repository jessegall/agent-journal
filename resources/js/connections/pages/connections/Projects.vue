<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import { useListQuery } from "@library/useListQuery";
import type { ProjectsPage } from "@library/CoreTypes";
import AddProjectDialog from "./partials/AddProjectDialog.vue";
import ConnectedProjects from "./partials/ConnectedProjects.vue";
import ProjectReader from "./partials/ProjectReader.vue";

/**
 * The owner's projects, and the one shown beside them: the agents working in it, and the others to assign to it.
 */
defineProps<{
    projects: NonNullable<ProjectsPage["projects"]>;
    shown?: ProjectsPage["shown"];
    exports: NonNullable<ProjectsPage["exports"]>;
    exportRefusal?: ProjectsPage["exportRefusal"];
    exportAttempt?: ProjectsPage["exportAttempt"];
    isLocalInstallation?: ProjectsPage["isLocalInstallation"];
}>();
const { visit } = useListQuery();

setLayoutProps({ title: "Projects" });
</script>

<template>
    <template v-if="projects.length === 0">
        <div class="relative h-full">
            <EmptyState title="No projects" text="The journal's own project shows here once it is set up." icon="folder" fill />
        </div>
    </template>
    <template v-else>
        <ListReaderLayout :narrow-shows="shown ? 'reader' : 'list'" :back="{ href: '?', label: 'Projects' }">
            <template #top>
                <PageHeader title="Projects" :count="projects.length">
                    <template #actions>
                        <AddProjectDialog
                            :exports="exports"
                            :attempt="exportAttempt ?? null"
                            :is-local-installation="isLocalInstallation ?? false"
                        />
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
                <ConnectedProjects :exports="exports" :refusal="exportRefusal ?? null" />
            </template>
            <template #reader>
                <template v-if="shown">
                    <ProjectReader :reader="shown" />
                </template>
                <template v-else>
                    <ReaderStart
                        icon="folder"
                        title="Projects"
                        text="Each project is a folder or repository agents work in. Choose one to see its agents."
                    />
                </template>
            </template>
        </ListReaderLayout>
    </template>
</template>
