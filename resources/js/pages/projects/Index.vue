<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import ListPageItem from "@components/list/ListPageItem.vue";
import LinkedFolderItem from "./partials/LinkedFolderItem.vue";
import { router } from "@inertiajs/vue3";
import { project } from "@/routes/connections";
import { computed, ref, useTemplateRef } from "vue";
import type { ProjectsPageLayout } from "@shared/CoreTypes";
import AddProjectDialog from "@components/projects/AddProjectDialog.vue";
import FolderReader from "./partials/FolderReader.vue";

/**
 * Every Projects page: the owner's projects and folders, and beside them what the page names for its slot, such as
 * one project. A folder that is no project yet is read beside the list on this page alone.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{
    results: ProjectsPageLayout["results"];
    frame: ProjectsPageLayout["frame"];
    filters: ProjectsPageLayout["filters"];
    selectedKey: ProjectsPageLayout["selectedKey"];
    exportItems: NonNullable<ProjectsPageLayout["exportItems"]>;
    exportRefusal?: ProjectsPageLayout["exportRefusal"];
    exportAttempt?: ProjectsPageLayout["exportAttempt"];
    exportAvailability?: ProjectsPageLayout["exportAvailability"];
    githubAccount: ProjectsPageLayout["githubAccount"];
    machineFolders: NonNullable<ProjectsPageLayout["machineFolders"]>;
}>();
const addProject = useTemplateRef("addProject");

/** Opens the project a folder just became, from the Add project dialog's last screen. */
function openLinked(folderId: string): void {
    const projectId = props.exportItems.find((folder) => folder.id === folderId)?.projectId ?? folderId;

    router.visit(project(projectId).url);
}

/** The folder that is no project yet shown in the reader, chosen in the list on this page alone. */
const shownFolderId = ref<string | null>(null);
const shownFolder = computed(() => props.exportItems.find((folder) => folder.id === shownFolderId.value) ?? null);

function openProject(projectId: string): void {
    shownFolderId.value = null;
    router.visit(project(projectId).url, { preserveState: true, preserveScroll: true });
}

const exportedItems = computed(() => new Map(
    props.exportItems.map(folder => [folder.projectId ?? `export:${folder.id}`, folder]),
));
const declaredKey = computed(() => shownFolderId.value === null
    ? props.selectedKey
    : `export:${shownFolderId.value}`);

</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="declaredKey"
        :is-reader-shown="Boolean(frame.slotComponent || shownFolder)"
        :page-props="{ ...$attrs, exportItems }" data-projects @dialog="addProject?.open()">
        <template #row="{ item, selected }">
            <template v-if="exportedItems.has(item.key)">
                <LinkedFolderItem :folder="exportedItems.get(item.key)!" :label="item.label" :selected="selected"
                    @open="openProject" @open-folder="shownFolderId = $event" />
            </template>
            <template v-else>
                <ListPageItem :item="item" :selected="selected"
                    :data-machine-folder="item.icon === 'connections' ? '' : undefined"
                    :data-unlinked-project="item.icon === 'folder' && item.href !== null ? '' : undefined" />
            </template>
        </template>
        <template v-if="shownFolder" #reader>
            <FolderReader :folder="shownFolder" />
        </template>
    </ListPageLayout>
    <AddProjectDialog ref="addProject" :exports="exportItems" :attempt="exportAttempt ?? null"
        :availability="exportAvailability" :github-account="githubAccount" @linked="openLinked" />
</template>
