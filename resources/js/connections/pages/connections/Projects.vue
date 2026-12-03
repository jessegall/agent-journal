<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListReaderLayout from "@library/ListReaderLayout";
import PageHeader from "@library/PageHeader";
import { useListQuery } from "@library/useListQuery";
import { computed, ref } from "vue";
import type { ProjectsPage } from "@library/CoreTypes";
import AddProjectDialog from "./partials/AddProjectDialog.vue";
import ConnectedProjects from "./partials/ConnectedProjects.vue";
import FolderReader from "./partials/FolderReader.vue";
import ProjectReader from "./partials/ProjectReader.vue";

/**
 * The owner's projects, and the one shown beside them: the agents working in it, and the others to assign to it.
 */
const props = defineProps<{
    projects: NonNullable<ProjectsPage["projects"]>;
    shown?: ProjectsPage["shown"];
    exports: NonNullable<ProjectsPage["exports"]>;
    exportRefusal?: ProjectsPage["exportRefusal"];
    exportAttempt?: ProjectsPage["exportAttempt"];
    isLocalInstallation?: ProjectsPage["isLocalInstallation"];
    githubAccount: ProjectsPage["githubAccount"];
    machineFolders: NonNullable<ProjectsPage["machineFolders"]>;
}>();
const { visit } = useListQuery();

/** The folder that is no project yet shown in the reader, chosen in the list on this page alone. */
const shownFolderId = ref<string | null>(null);
const shownFolder = computed(() => props.exports.find((folder) => folder.id === shownFolderId.value) ?? null);
const shownProjectFolder = computed(() => props.exports.find((folder) => folder.projectId === props.shown?.project.id) ?? null);

function openProject(projectId: string): void {
    shownFolderId.value = null;
    visit({ shown: projectId, assignedPage: null, otherPage: null });
}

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
                <PageHeader title="Projects">
                    <template #actions>
                        <AddProjectDialog
                            :exports="exports"
                            :attempt="exportAttempt ?? null"
                            :is-local-installation="isLocalInstallation ?? false"
                            :github-account="githubAccount"
                        />
                    </template>
                </PageHeader>
            </template>
            <template #list>
                <ConnectedProjects :exports="exports" :refusal="exportRefusal ?? null" :projects="projects"
                    :machine-folders="machineFolders" :shown-id="shown?.project.id ?? null" :shown-folder-id="shownFolderId"
                    @open="openProject" @open-folder="shownFolderId = $event" />
            </template>
            <template #reader>
                <template v-if="shownFolder">
                    <FolderReader :folder="shownFolder" />
                </template>
                <template v-else-if="shown">
                    <ProjectReader :reader="shown" :folder="shownProjectFolder" />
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
