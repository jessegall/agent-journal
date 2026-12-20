<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import DockerFolderSection from "./DockerFolderSection.vue";
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import type { ProjectDockerData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * A project's own Docker, read when the dialog opens: the disk, each folder's Docker and the switch.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: ProjectDockerData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("projects.frontend.docker.project_docker_dialog.title");
const CLOSE = translate("projects.frontend.docker.project_docker_dialog.close");
</script>

<template>
    <OpenedDialog :title="TITLE" :close-label="CLOSE">
        <template v-if="content">
            <div class="flex flex-col gap-4 px-4 pt-3.5 pb-4">
                <p class="text-body text-text-2" v-text="content.note" />
                <FactList fixed-terms>
                    <FactItem :term="content.diskLabel">{{ content.disk }}</FactItem>
                </FactList>
                <template v-for="folder in content.folders" :key="folder.heading">
                    <DockerFolderSection :folder="folder" />
                </template>
                <template v-if="!content.folders.length">
                    <p class="text-body text-text-3" v-text="content.emptyNotice" />
                </template>
            </div>
        </template>
        <template v-if="content" #secondary><PageActionButton :action="content.switchAction" /></template>
    </OpenedDialog>
</template>
