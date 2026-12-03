<script setup lang="ts">
import Chip from "@library/Chip";
import GroupLabel from "@library/GroupLabel";
import Icon from "@library/Icon";
import TitledSection from "@library/TitledSection";
import { sendPageAction } from "@library/pageActions";
import type { ProjectData, ProjectExportRowData } from "@library/CoreTypes";
import { connect, reattach } from "@generated/routes/connections/projects";
import { computed } from "vue";
import ListRow from "@library/ListRow";
import LinkedFolderRow from "./LinkedFolderRow.vue";

/**
 * The one list of the Projects page: each linked folder once, opening its project, then each project that has no
 * linked folder, such as the journal's own.
 */
const props = defineProps<{
    exports: ProjectExportRowData[];
    refusal: string | null;
    projects: ProjectData[];
    shownId: string | null;
}>();
const emit = defineEmits<{ open: [projectId: string] }>();

const linkedProjectIds = computed(() => new Set(props.exports.map((folder) => folder.projectId)));
const unlinkedProjects = computed(() => props.projects.filter((project) => !linkedProjectIds.value.has(project.id)));

function connectFolder(folder: ProjectExportRowData): void {
    sendPageAction(connect(), { exportId: folder.id, label: folder.id }, { only: ["projects", "exports"] });
}

function reattachFolder(projectId: string): void {
    sendPageAction(reattach(projectId), {}, { only: ["projects", "exports"] });
}
</script>

<template>
    <TitledSection title="Linked folders on this computer" :level="3" compact class="px-3 py-3"
        data-exported-folders>
        <template #summary><span class="text-small text-text-3 tabular-nums">{{ exports.length }}</span></template>
        <template v-if="refusal">
            <p class="text-badge text-danger" role="alert" data-export-refusal>{{ refusal }}</p>
        </template>
        <ul role="list" data-projects>
            <template v-for="folder in exports" :key="folder.id">
                <li>
                    <LinkedFolderRow :folder="folder" :selected="folder.projectId !== null && folder.projectId === shownId"
                        @connect="connectFolder" @reattach="reattachFolder" @open="emit('open', $event)" />
                </li>
            </template>
            <template v-for="project in unlinkedProjects" :key="project.id">
                <li>
                    <ListRow opens variant="two" :selected="project.id === shownId" class="gap-2.5 px-1.5"
                        data-unlinked-project @click="emit('open', project.id)">
                        <template #lead>
                            <span class="grid size-8 shrink-0 place-items-center rounded-field border border-line bg-chip text-text-2">
                                <Icon name="folder" :size="16" />
                            </span>
                        </template>
                        <template #title>{{ project.label }}</template>
                        <template #subline>Project with no linked folder</template>
                    </ListRow>
                </li>
            </template>
        </ul>
        <div class="mt-3 flex items-center justify-between gap-2">
            <GroupLabel>Linked from other computers</GroupLabel>
            <Chip variant="faint">Later</Chip>
        </div>
        <p class="flex items-center gap-2 rounded-field border border-dashed border-line px-2.5 py-2 text-small text-text-3">
            <Icon name="connections" :size="16" />
            Folders linked from other computers will appear here.
        </p>
    </TitledSection>
</template>
