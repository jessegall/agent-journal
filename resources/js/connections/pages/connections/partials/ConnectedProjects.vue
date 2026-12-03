<script setup lang="ts">
import type { HostMachineFolderResource, ProjectData, ProjectExportRowData } from "@library/CoreTypes";
import { computed } from "vue";
import ListRow from "@library/ListRow";
import LinkedFolderRow from "./LinkedFolderRow.vue";
import ProjectIcon from "./ProjectIcon.vue";

/**
 * The one list of the Projects page, as plain rows of an icon, a name and a path: each folder linked on this computer,
 * then each folder linked from another computer, then each project with no linked folder, such as the journal's own.
 */
const props = defineProps<{
    exports: ProjectExportRowData[];
    refusal: string | null;
    projects: ProjectData[];
    machineFolders: HostMachineFolderResource[];
    shownId: string | null;
    shownFolderId: string | null;
}>();
const emit = defineEmits<{ open: [projectId: string]; openFolder: [folderId: string] }>();

const linkedProjectIds = computed(() => new Set([
    ...props.exports.map((folder) => folder.projectId),
    ...props.machineFolders.map((folder) => folder.projectId),
]));
const projectLabels = computed(() => new Map(props.projects.map((project) => [project.id, project.label])));
const unlinkedProjects = computed(() => props.projects.filter((project) => !linkedProjectIds.value.has(project.id)));

</script>

<template>
    <template v-if="refusal">
        <p class="px-3 pt-2 text-badge text-danger" role="alert" data-export-refusal>{{ refusal }}</p>
    </template>
    <ul role="list" data-projects>
        <template v-for="folder in exports" :key="folder.id">
            <li>
                <LinkedFolderRow :folder="folder"
                    :selected="folder.projectId !== null ? folder.projectId === shownId : folder.id === shownFolderId"
                    @open="emit('open', $event)" @open-folder="emit('openFolder', $event)" />
            </li>
        </template>
        <template v-for="folder in machineFolders" :key="folder.id">
            <li>
                <ListRow opens variant="two" :selected="folder.projectId === shownId" data-machine-folder
                    @click="emit('open', folder.projectId)">
                    <template #lead><ProjectIcon name="connections" /></template>
                    <template #title>{{ projectLabels.get(folder.projectId) ?? folder.path }}</template>
                    <template #subline><span class="font-mono">{{ folder.path }}</span></template>
                </ListRow>
            </li>
        </template>
        <template v-for="project in unlinkedProjects" :key="project.id">
            <li>
                <ListRow opens variant="two" :selected="project.id === shownId" data-unlinked-project
                    @click="emit('open', project.id)">
                    <template #lead><ProjectIcon name="folder" /></template>
                    <template #title>{{ project.label }}</template>
                    <template #subline>No folder</template>
                </ListRow>
            </li>
        </template>
    </ul>
</template>
