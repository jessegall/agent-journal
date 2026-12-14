<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import TitledSection from "@components/display/TitledSection.vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import ReaderLines from "@components/reader/ReaderLines.vue";
import type { DeletionsData } from "@/generated/types/core";
import { translate } from "@shared/translate";

/**
 * What would be lost with a record or its files, read when the dialog opens, and the Delete that agrees to lose exactly
 * that.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    recordId: string;
    deletions?: DeletionsData;
}>();

const emit = defineEmits<{
    close: [];
}>();

const READING = translate("core.frontend.deletion.delete_dialog.reading");
const CANCEL = translate("core.frontend.deletion.delete_dialog.cancel");

// ----------[ Computed ]----------

const deletion = computed(() => props.deletions?.deletions.find((candidate) => candidate.recordId === props.recordId));
const title = computed(() => deletion.value?.title ?? READING);

// ----------[ Lifecycle ]----------

onMounted(() => router.reload({ only: ["deletions"], preserveErrors: true }));
</script>

<template>
    <Dialog open :title="title" @close="emit('close')">
        <div class="space-y-4 px-5 py-4" data-deletion>
            <template v-if="deletion">
                <p class="text-body text-text-3" v-text="deletion.line" />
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
            <template v-if="deletion">
                <PageActionButton :action="deletion.deleteAction" is-primary @click="emit('close')" />
            </template>
        </template>
    </Dialog>
</template>
