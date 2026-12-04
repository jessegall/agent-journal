<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import ListPageRow from "@components/list/ListPageRow.vue";
import LinkedFolderRow from "./partials/LinkedFolderRow.vue";
import { useListQuery } from "@shared/useListQuery";
import { computed, ref, useTemplateRef } from "vue";
import type { FolderSearchData } from "@generated/types/connections";
import type { ProjectsPage } from "@shared/CoreTypes";
import AddProjectDialog from "@components/projects/AddProjectDialog.vue";
import FolderReader from "./partials/FolderReader.vue";
import ProjectReader from "./partials/ProjectReader.vue";

/**
 * The owner's projects, and the one shown beside them: the agents working in it, and the others to assign to it.
 */
const props = defineProps<{
    layout: ProjectsPage["layout"];
    shown?: ProjectsPage["shown"];
    exports: NonNullable<ProjectsPage["exports"]>;
    exportRefusal?: ProjectsPage["exportRefusal"];
    exportAttempt?: ProjectsPage["exportAttempt"];
    isLocalInstallation?: ProjectsPage["isLocalInstallation"];
    folderSearch?: FolderSearchData | null;
    githubAccount: ProjectsPage["githubAccount"];
    machineFolders: NonNullable<ProjectsPage["machineFolders"]>;
}>();
const { visit } = useListQuery();
const addProject = useTemplateRef("addProject");

/** The folder that is no project yet shown in the reader, chosen in the list on this page alone. */
const shownFolderId = ref<string | null>(null);
const shownFolder = computed(() => props.exports.find((folder) => folder.id === shownFolderId.value) ?? null);
const shownProjectFolder = computed(() => props.exports.find((folder) => folder.projectId === props.shown?.project.id) ?? null);

function openProject(projectId: string): void {
    shownFolderId.value = null;
    visit({ shown: projectId, assignedPage: null, otherPage: null });
}

const exportedRows = computed(() => new Map(
    props.exports.map(folder => [folder.projectId ?? `export:${folder.id}`, folder]),
));
const ownLayout = computed(() => shownFolderId.value === null
    ? props.layout
    : { ...props.layout, selectedKey: `export:${shownFolderId.value}` });

</script>

<template>
    <ListPageLayout :layout="ownLayout" :is-reader-shown="Boolean(shown || shownFolder)"
        data-projects @dialog="addProject?.open()">
        <template #row="{ item, selected }">
            <template v-if="exportedRows.has(item.key)">
                <LinkedFolderRow :folder="exportedRows.get(item.key)!" :label="item.label" :selected="selected"
                    @open="openProject" @open-folder="shownFolderId = $event" />
            </template>
            <template v-else>
                <ListPageRow :item="item" :selected="selected"
                    :data-machine-folder="item.icon === 'connections' ? '' : undefined"
                    :data-unlinked-project="item.icon === 'folder' && item.href !== null ? '' : undefined" />
            </template>
        </template>
        <template v-if="shownFolder" #reader>
            <FolderReader :folder="shownFolder" />
        </template>
        <template v-else-if="shown" #reader>
            <ProjectReader :reader="shown" :folder="shownProjectFolder" />
        </template>
    </ListPageLayout>
    <AddProjectDialog ref="addProject" :exports="exports" :attempt="exportAttempt ?? null"
        :is-local-installation="isLocalInstallation ?? false" :github-account="githubAccount" :search="folderSearch" />
</template>
