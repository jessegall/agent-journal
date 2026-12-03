<script setup lang="ts">
import Chip from "@library/Chip";
import GroupLabel from "@library/GroupLabel";
import Icon from "@library/Icon";
import TitledSection from "@library/TitledSection";
import { sendPageAction } from "@library/pageActions";
import type { ProjectExportRowData } from "@library/CoreTypes";
import { connect, reattach } from "@generated/routes/connections/projects";
import LinkedFolderRow from "./LinkedFolderRow.vue";

defineProps<{ exports: ProjectExportRowData[]; refusal: string | null }>();

function connectFolder(folder: ProjectExportRowData): void {
    sendPageAction(connect(), { exportId: folder.id, label: folder.id }, { only: ["projects", "exports"] });
}

function reattachFolder(projectId: string): void {
    sendPageAction(reattach(projectId), {}, { only: ["projects", "exports"] });
}
</script>

<template>
    <TitledSection title="Linked folders on this computer" :level="3" compact class="border-t border-line px-3 py-3"
        data-exported-folders>
        <template #summary><span class="text-small text-text-3 tabular-nums">{{ exports.length }}</span></template>
        <template v-if="refusal">
            <p class="text-badge text-danger" role="alert" data-export-refusal>{{ refusal }}</p>
        </template>
        <ul role="list">
            <template v-for="folder in exports" :key="folder.id">
                <li><LinkedFolderRow :folder="folder" @connect="connectFolder" @reattach="reattachFolder" /></li>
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
