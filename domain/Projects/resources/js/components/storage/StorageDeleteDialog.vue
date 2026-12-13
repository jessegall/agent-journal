<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import TitledSection from "@components/display/TitledSection.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { ProjectStorageContentsData } from "@generated/types/projects";
import { translate } from "@shared/translate";

/**
 * What would be lost with one copy or volume, read with Git when the dialog opens, and the Delete that agrees to lose
 * exactly that.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    storageId: string;
    storageContents?: ProjectStorageContentsData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const TITLE = translate("projects.frontend.storage.storage_delete_dialog.title");
const LINE = translate("projects.frontend.storage.storage_delete_dialog.line");
const READING = translate("projects.frontend.storage.storage_delete_dialog.reading");
const CANCEL = translate("projects.frontend.storage.storage_delete_dialog.cancel");

// ----------[ Computed ]----------

const deletion = computed(() => props.storageContents?.storages.find((storage) => storage.storageId === props.storageId));

// ----------[ Lifecycle ]----------

onMounted(() => router.reload({ only: ["storageContents"], preserveErrors: true }));
</script>

<template>
    <Dialog open :title="TITLE" @close="emit('close')">
        <div class="space-y-4 px-5 py-4" data-storage-contents>
            <p class="text-body text-text-3" v-text="LINE" />
            <template v-if="deletion">
                <template v-for="section in deletion.sections" :key="section.title">
                    <TitledSection :title="section.title" :level="3" compact>
                        <ReaderLines :lines="section.lines" />
                    </TitledSection>
                </template>
            </template>
            <template v-else><LoadingText :text="READING" /></template>
        </div>
        <template #footer>
            <GhostButton @click="emit('close')">{{ CANCEL }}</GhostButton>
            <template v-if="deletion"><PageActionButton :action="deletion.deleteAction" is-primary /></template>
        </template>
    </Dialog>
</template>
