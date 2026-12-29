<script setup lang="ts">
import OpenedDialog from "@components/dialog/OpenedDialog.vue";
import DeleteDialog from "@components/deletion/DeleteDialog.vue";
import type { ProjectDeletionData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * A delete dialog of a project: what would be lost, or a line in its place while the files are read.
 */

// ----------[ Setup ]----------

defineProps<{
    content?: { deletion: ProjectDeletionData };
}>();

const emit = defineEmits<{
    close: [];
}>();

const CANCEL = translate("core.frontend.words.cancel");
</script>

<template>
    <template v-if="content?.deletion.deletion">
        <DeleteDialog :content="content.deletion.deletion" @close="emit('close')" />
    </template>
    <template v-else>
        <OpenedDialog :title="content?.deletion.title" :close-label="CANCEL">
            <p class="m-0 px-4 pt-3.5 pb-4 text-body text-text-3" v-text="content?.deletion.notice" />
        </OpenedDialog>
    </template>
</template>
