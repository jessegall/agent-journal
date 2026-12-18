<script setup lang="ts">
import ActionRow from "@components/layout/ActionBar.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import DockerFolderSection from "./DockerFolderSection.vue";
import ReadingDialog from "@components/dialog/ReadingDialog.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import type { ProjectDockerData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * A project's own Docker, read when the dialog opens: the disk, each folder's Docker and the switch.
 */

// ----------[ Setup ]----------

defineProps<{
    projectId: string;
    projectDocker?: ProjectDockerData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("projects.frontend.docker.project_docker_dialog.title");
const READING = translate("projects.frontend.docker.project_docker_dialog.reading");
const CLOSE = translate("projects.frontend.docker.project_docker_dialog.close");
</script>

<template>
    <ReadingDialog
        :title="TITLE"
        only="projectDocker"
        :values="{ record: projectId }"
        :waiting-text="READING"
        :close-label="CLOSE"
        @close="emit('close')"
    >
        <template v-if="projectDocker">
            <div class="flex flex-col gap-4 px-5 py-4">
                <p class="text-body text-text-2" v-text="projectDocker.note" />
                <FactList fixed-terms>
                    <FactItem :term="projectDocker.diskLabel">{{ projectDocker.disk }}</FactItem>
                </FactList>
                <template v-for="folder in projectDocker.folders" :key="folder.heading">
                    <DockerFolderSection :folder="folder" />
                </template>
                <template v-if="!projectDocker.folders.length">
                    <p class="text-body text-text-3" v-text="projectDocker.emptyNotice" />
                </template>
                <ActionRow>
                    <PageActionButton :action="projectDocker.switchAction" />
                </ActionRow>
            </div>
        </template>
    </ReadingDialog>
</template>
